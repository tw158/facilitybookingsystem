<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityClosure;
use App\Models\User;
use App\Services\BookingService;
use App\Services\SharedCapacity;
use App\Services\BookingApiClient;
use App\Support\UserBookingProof;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SharedCapacityBookingTest extends TestCase
{
    use RefreshDatabase;

    private function facility(int $capacity = 3, array $extra = []): Facility
    {
        return Facility::create(array_replace([
            'name'=>'Test Swimming Pool', 'type'=>'Sports facility', 'sport_type'=>'Swimming',
            'booking_mode'=>'shared_capacity', 'capacity'=>$capacity, 'unit_count'=>1,
            'location'=>'Test sports centre', 'is_active'=>true,
            'operating_days'=>range(1, 7), 'opening_time'=>'08:00:00',
            'closing_time'=>'22:00:00', 'slot_minutes'=>60,
        ], $extra));
    }

    private function start(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Kuala_Lumpur')->addDays(3)->setTime(10, 0, 0);
    }

    private function submit(Facility $facility, User $user, ?CarbonImmutable $from = null,
        int $hours = 1, array $extra = []): Booking
    {
        $from ??= $this->start();
        return app(BookingService::class)->create($user, array_replace([
            'facility_id'=>$facility->id, 'starts_at'=>$from->toIso8601String(),
            'ends_at'=>$from->addHours($hours)->toIso8601String(),
        ], $extra));
    }

    private function assertRejected(callable $operation, string $field): void
    {
        try { $operation(); $this->fail('Expected a validation error.'); }
        catch (ValidationException $error) { $this->assertArrayHasKey($field, $error->errors()); }
    }

    public function test_multiple_students_fill_one_shared_slot_and_releases_restore_capacity(): void
    {
        $facility = $this->facility();
        $students = User::factory()->count(4)->create();
        $first = $this->submit($facility, $students[0]);
        $second = $this->submit($facility, $students[1]);
        $third = $this->submit($facility, $students[2]);
        $first->update(['status'=>'approved']);
        $this->assertRejected(fn () => $this->submit($facility, $students[3]), 'starts_at');
        $this->assertSame(3, $facility->bookings()->whereIn('status',['pending','approved'])->count());

        $second->update(['status'=>'rejected']);
        $fourth = $this->submit($facility, $students[3]);
        $this->assertSame(1, $fourth->unit_number);
        app(BookingService::class)->cancel($third, $students[2]);
        $this->assertSame('cancelled', $third->fresh()->status);
        $this->assertSame(2, $facility->bookings()->whereIn('status',['pending','approved'])->count());
    }

    public function test_duplicate_personal_booking_and_manipulated_unit_are_rejected(): void
    {
        $facility = $this->facility();
        $student = User::factory()->create();
        $this->submit($facility, $student);
        $this->assertRejected(fn () => $this->submit($facility, $student), 'starts_at');
        $this->assertRejected(fn () => $this->submit($facility, User::factory()->create(),
            extra:['unit_number'=>2]), 'unit_number');
    }

    public function test_student_cannot_exceed_the_active_future_booking_quota(): void
    {
        config(['booking.max_active_per_student' => 3]);
        $facility = $this->facility(10);
        $student = User::factory()->create();
        $from = $this->start();

        $first = $this->submit($facility, $student, $from);
        $this->submit($facility, $student, $from->addDay());
        $this->submit($facility, $student, $from->addDays(2));

        $this->assertRejected(
            fn () => $this->submit($facility, $student, $from->addDays(3)),
            'booking',
        );

        app(BookingService::class)->cancel($first, $student);
        $replacement = $this->submit($facility, $student, $from->addDays(3));

        $this->assertSame('pending', $replacement->status);
    }

    public function test_each_segment_is_checked_and_adjacent_slots_do_not_conflict(): void
    {
        $facility = $this->facility(1);
        $from = $this->start();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $third = User::factory()->create();
        $this->submit($facility, $first, $from);
        $this->submit($facility, $second, $from->addHour());
        $this->submit($facility, $third, $from->addHours(2));
        $this->assertRejected(fn () => $this->submit($facility, User::factory()->create(), $from, 2), 'starts_at');

        $separate = [['starts_at'=>$from, 'ends_at'=>$from->addHour()],
            ['starts_at'=>$from->addHour(), 'ends_at'=>$from->addHours(2)]];
        $this->assertSame(1, SharedCapacity::peak($separate, $from));
        $this->assertSame(1, SharedCapacity::reservedFor($separate, $from->addHour(), $from->addHours(2)));
        $this->assertTrue(SharedCapacity::hasRoomForEverySlot($separate, $from,
            $from->addHours(2), 60, 2));
    }

    public function test_only_active_students_can_book_and_local_closures_hours_are_enforced(): void
    {
        $facility = $this->facility();
        foreach (['admin', 'lecturer'] as $role) {
            $this->assertRejected(fn () => $this->submit($facility,
                User::factory()->create(['role'=>$role])), 'booking');
        }
        $this->assertRejected(fn () => $this->submit($facility,
            User::factory()->create(['status'=>'inactive'])), 'booking');
        $student = User::factory()->create();
        $this->assertRejected(fn () => $this->submit($facility, $student,
            $this->start()->setTime(7, 0)), 'facility_id');
        $this->assertRejected(fn () => $this->submit($facility, $student,
            CarbonImmutable::now('Asia/Kuala_Lumpur')->subDay()->setTime(10, 0)), 'from');
        $closure = FacilityClosure::create([
            'facility_id'=>$facility->id, 'unit_number'=>null,
            'starts_at'=>$this->start()->setTimezone('UTC'),
            'ends_at'=>$this->start()->addHour()->setTimezone('UTC'),
            'reason'=>'Test closure', 'closed_by'=>User::factory()->create(['role'=>'admin'])->id,
        ]);
        $this->assertRejected(fn () => $this->submit($facility, $student), 'facility_id');
        $closure->update(['reopened_at'=>now()]);
        $facility->update(['is_active'=>false]);
        $this->assertRejected(fn () => $this->submit($facility, $student), 'facility_id');
    }

    public function test_admin_configuration_requires_shared_mode_and_safe_capacity(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $input = ['name'=>'QA Gym', 'type'=>'Sports facility', 'sport_type'=>'Gym',
            'capacity'=>3, 'location'=>'QA block', 'is_active'=>1];
        $this->actingAs($admin)->post('/admin/facilities', $input)->assertSessionHasNoErrors();
        $gym = Facility::where('name','QA Gym')->firstOrFail();
        $this->assertSame('shared_capacity', $gym->booking_mode);
        $this->assertSame(1, $gym->unit_count);
        $this->from('/admin/facilities')->post('/admin/facilities', array_replace($input,
            ['name'=>'Invalid Gym', 'booking_mode'=>'exclusive']))->assertSessionHasErrors('booking_mode');
        $this->from('/admin/facilities')->post('/admin/facilities', array_replace($input,
            ['name'=>'Invalid Capacity', 'capacity'=>0]))->assertSessionHasErrors('capacity');
        $this->from('/admin/facilities')->post('/admin/facilities', array_replace($input,
            ['name'=>'Invalid Unit', 'unit_count'=>3]))->assertSessionHasErrors('unit_count');

        $this->submit($gym, User::factory()->create());
        $this->submit($gym, User::factory()->create());
        $this->from('/admin/facilities')->patch('/admin/facilities/'.$gym->id,
            array_replace($input, ['capacity'=>1]))->assertSessionHasErrors('capacity');
        $this->assertSame(3, $gym->fresh()->capacity);
        $this->from('/admin/facilities')->patch('/admin/facilities/'.$gym->id,
            array_replace($input, ['sport_type'=>'Badminton', 'booking_mode'=>'exclusive']))
            ->assertSessionHasErrors('booking_mode');

        $old = $this->facility(4, ['name'=>'Convertible court', 'sport_type'=>'Badminton',
            'booking_mode'=>'exclusive', 'unit_count'=>3]);
        $this->from('/admin/facilities')->patch('/admin/facilities/'.$old->id,
            array_replace($input, ['name'=>'Converted swimming', 'sport_type'=>'Swimming',
                'booking_mode'=>'shared_capacity']))->assertSessionHasNoErrors();
        $this->assertSame(1, $old->fresh()->unit_count);
        $this->assertSame('shared_capacity', $old->fresh()->booking_mode);
    }

    public function test_facility_api_reports_shared_capacity_without_personal_data(): void
    {
        $facility = $this->facility(3);
        $student = User::factory()->create();
        $this->submit($facility, $student);
        $token = 'shared-facility-api-token';
        config(['user_management.user_api_clients.booking'=>hash('sha256', $token)]);
        $id = (string) Str::uuid();
        $headers = ['Authorization'=>'Bearer '.$token];
        $this->getJson('/api/facilities/'.$facility->id.'?requestID='.$id, $headers)
            ->assertOk()->assertJsonPath('data.bookingMode','shared_capacity')
            ->assertJsonPath('data.maxCapacity',3)->assertJsonPath('data.maxPeoplePerBooking',1);

        Http::fake(fn ($request) => Http::response([
            'status'=>'S', 'timeStamp'=>now('UTC')->format('Y-m-d H:i:s'),
            'requestID'=>$request['requestID'], 'message'=>'Schedule retrieved.',
            'data'=>[['facilityId'=>$facility->id, 'unitNumber'=>1,
                'startTime'=>$this->start()->toIso8601String(),
                'endTime'=>$this->start()->addHour()->toIso8601String(),
                'bookingStatus'=>'pending']],
        ]));
        $from = urlencode($this->start()->toIso8601String());
        $to = urlencode($this->start()->addHour()->toIso8601String());
        $this->getJson('/api/facilities/'.$facility->id.'/availability?requestID='.Str::uuid()
            .'&from='.$from.'&to='.$to, $headers)->assertOk()
            ->assertJsonPath('data.bookingMode','shared_capacity')
            ->assertJsonPath('data.reservedCapacity',1)
            ->assertJsonPath('data.remainingCapacity',2)
            ->assertJsonPath('data.slots.0.remainingCapacity',2);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/bookings/schedule'));
    }

    public function test_student_page_shows_personal_capacity_without_fake_courts(): void
    {
        $facility = $this->facility(3);
        Http::fake(fn ($request) => Http::response([
            'status'=>'S', 'timeStamp'=>now('UTC')->format('Y-m-d H:i:s'),
            'requestID'=>$request['requestID'], 'message'=>'Schedule retrieved.', 'data'=>[],
        ]));
        $this->actingAs(User::factory()->create())
            ->get('/facilities/'.$facility->id.'?date='.$this->start()->toDateString())
            ->assertOk()->assertSee('Shared Capacity Booking')
            ->assertSee('This reservation is for your personal use only. Guests are not permitted.')
            ->assertSee('Reserved spaces')->assertSee('Remaining spaces')
            ->assertSee('3 spaces left')->assertDontSee('Court 1')
            ->assertSee('data-slot-panel="availability" hidden', false)
            ->assertSee('data-slot-panel="booking" hidden', false);
    }

    public function test_shared_closure_history_shows_local_time_and_whole_facility_label(): void
    {
        $facility = $this->facility();
        $admin = User::factory()->create(['role'=>'admin']);
        $local = $this->start();
        FacilityClosure::create([
            'facility_id'=>$facility->id, 'unit_number'=>null,
            'starts_at'=>$local->setTimezone('UTC'),
            'ends_at'=>$local->addHour()->setTimezone('UTC'),
            'reason'=>'Test closure display', 'closed_by'=>$admin->id,
        ]);
        $this->actingAs($admin)->get('/admin/facilities')->assertOk()
            ->assertSee($local->format('d M Y H:i'))
            ->assertSee('aria-label="Close '.$facility->name.'"', false)
            ->assertDontSee('Close the whole facility or one personal space.');
    }

    public function test_approval_api_preserves_capacity_and_reports_personal_booking(): void
    {
        $facility = $this->facility(2);
        $student = User::factory()->create();
        $booking = $this->submit($facility, $student);
        $token = 'shared-approval-api-token';
        config(['user_management.user_api_clients.approval'=>hash('sha256', $token)]);
        $headers = ['Authorization'=>'Bearer '.$token];
        $this->getJson('/api/approval/bookings?requestID='.Str::uuid(), $headers)
            ->assertOk()->assertJsonPath('data.records.0.bookingMode','shared_capacity')
            ->assertJsonPath('data.records.0.sportType','Swimming')
            ->assertJsonPath('data.records.0.unitLabel','Personal reservation · 1 person');
        $id = (string) Str::uuid();
        $this->patchJson('/api/bookings/'.$booking->id.'/decision?requestID='.$id,
            ['requestID'=>$id, 'decision'=>'approved'], $headers)
            ->assertOk()->assertJsonPath('data.bookingStatus','approved');
        $this->assertSame(1, $facility->bookings()->whereIn('status',['pending','approved'])->count());
        $second = $this->submit($facility, User::factory()->create());
        $thirdStudent = User::factory()->create();
        $this->assertRejected(fn () => $this->submit($facility, $thirdStudent), 'starts_at');
        $rejectId = (string) Str::uuid();
        $this->patchJson('/api/bookings/'.$second->id.'/decision?requestID='.$rejectId,
            ['requestID'=>$rejectId, 'decision'=>'rejected'], $headers)->assertOk();
        $this->submit($facility, $thirdStudent);
    }

    public function test_facade_uses_user_and_facility_apis_before_shared_booking(): void
    {
        $facility = $this->facility();
        $student = User::factory()->create();
        $calls = [];
        Http::fake(function ($request) use ($student, $facility, &$calls) {
            $url = $request->url();
            $kind = str_contains($url, '/api/users/') ? 'user'
                : (str_ends_with(parse_url($url, PHP_URL_PATH), '/availability') ? 'availability' : 'facility');
            $calls[] = $kind;
            $data = match ($kind) {
                'user' => ['userId'=>$student->id, 'role'=>'student', 'accountStatus'=>'active'],
                'facility' => ['facilityId'=>$facility->id, 'active'=>true, 'unitCount'=>1,
                    'bookingMode'=>'shared_capacity', 'maxCapacity'=>3,
                    'maxPeoplePerBooking'=>1, 'requiresUnitSelection'=>false],
                'availability' => ['facilityId'=>$facility->id, 'available'=>true,
                    'bookingMode'=>'shared_capacity', 'remainingCapacity'=>3,
                    'slots'=>[['available'=>true]], 'reason'=>'Available'],
            };
            return Http::response(['status'=>'S', 'requestID'=>$request['requestID'],
                'timeStamp'=>now('UTC')->format('Y-m-d H:i:s'),
                'message'=>'Verified.', 'data'=>$data]);
        });
        $this->actingAs($student)->post('/bookings', [
            'facility_id'=>$facility->id, 'starts_at'=>$this->start()->toIso8601String(),
            'ends_at'=>$this->start()->addHour()->toIso8601String(),
            'participant_count'=>99, 'user_id'=>999,
        ])->assertSessionHasNoErrors();
        $this->assertSame(['user','facility','availability'], $calls);
        $this->assertDatabaseHas('bookings', ['facility_id'=>$facility->id,
            'user_id'=>$student->id, 'unit_number'=>1, 'status'=>'pending']);
        $this->assertSame(1, $facility->bookings()->count());
    }

    public function test_guest_admin_and_legacy_lecturer_cannot_submit_student_booking(): void
    {
        $facility = $this->facility();
        $data = ['facility_id'=>$facility->id, 'starts_at'=>$this->start()->toIso8601String(),
            'ends_at'=>$this->start()->addHour()->toIso8601String()];
        $this->post('/bookings', $data)->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role'=>'admin']))
            ->post('/bookings', $data)->assertForbidden();
        $this->actingAs(User::factory()->create(['role'=>'lecturer']))
            ->post('/bookings', $data)->assertRedirect('/login');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_history_provider_and_consumer_keep_shared_details(): void
    {
        $facility = $this->facility();
        $student = User::factory()->create();
        $this->submit($facility, $student);
        $token = str_repeat('shared-history-token-', 2);
        config(['user_management.user_booking_token'=>$token,
            'user_management.user_api_clients.user'=>hash('sha256', $token)]);
        $id = (string) Str::uuid();
        $issued = time();
        $query = http_build_query(['userId'=>$student->id, 'requestID'=>$id,
            'issuedAt'=>$issued, 'userProof'=>UserBookingProof::sign($student->id, $id, $issued, $token)]);
        $data = $this->getJson('/api/bookings?'.$query, ['Authorization'=>'Bearer '.$token])
            ->assertOk()->assertJsonPath('data.0.bookingMode','shared_capacity')
            ->assertJsonPath('data.0.sportType','Swimming')
            ->assertJsonPath('data.0.assignedUnitLabel','Personal reservation · 1 person')
            ->json('data');
        Http::fake(fn ($request) => Http::response(['status'=>'S',
            'requestID'=>$request['requestID'], 'timeStamp'=>now('UTC')->format('Y-m-d H:i:s'),
            'message'=>'Bookings retrieved.', 'data'=>$data]));
        $records = app(BookingApiClient::class)->forUser($student);
        $this->assertSame('success', $records['state']);
        $this->assertSame('shared_capacity', $records['records'][0]['bookingMode']);
        $this->actingAs($student)->get('/my-bookings')->assertOk()
            ->assertSee('Swimming · Personal reservation · 1 person')
            ->assertDontSee('Court 1');
    }
}
