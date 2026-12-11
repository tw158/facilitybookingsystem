<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{Facility,FacilityMaintenancePeriod,Booking,User};
use App\Services\{FacilityAvailabilityService,FacilityBookingClient,BookingService,UserApiClient};
use App\Support\FacilityInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FacilityManagementTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $credential = str_repeat('test-facility-booking-history-', 2);
        config(['user_management.user_booking_token' => $credential,
            'user_management.user_api_clients.user' => hash('sha256', $credential),
            'user_management.approval_token' => str_repeat('test-facility-approval-', 2),
            'user_management.user_api_clients.approval' => hash('sha256', str_repeat('test-facility-approval-', 2))]);
        // These existing Facility tests isolate User API verification; BookingFacadeTest covers it.
        $this->app->bind(UserApiClient::class, fn () => new class extends UserApiClient {
            public function verifyRequester(User $requester): void {}
        });
        Http::fake(function ($request) {
            if (str_contains($request->url(), '/api/facilities/')) return $this->facilityApiResponse($request);
            if (str_contains($request->url(), '/decision')) {
                preg_match('~/api/bookings/(\d+)/decision~', $request->url(), $parts);
                $booking = Booking::find((int) ($parts[1] ?? 0));
                if (!$booking || $booking->status !== 'pending') return Http::response(['status'=>'F'], 422);
                $booking->update(['status'=>$request['decision']]);
                return Http::response(['status'=>'S','requestID'=>$request['requestID'],
                    'timeStamp'=>now('UTC')->format('Y-m-d H:i:s'),'message'=>'Decision saved.',
                    'data'=>['bookingId'=>$booking->id,'userId'=>$booking->user_id,'bookingStatus'=>$booking->status]]);
            }
            if (str_contains($request->url(), '/api/bookings?')) return $this->bookingHistoryResponse($request);
            $from = \Carbon\CarbonImmutable::parse($request['from']);
            $to = \Carbon\CarbonImmutable::parse($request['to']);
            $records = Booking::where('facility_id', $request['facilityId'])
                ->whereIn('status', ['pending', 'approved'])
                ->where('starts_at', '<', $to)->where('ends_at', '>', $from)->get();
            return Http::response(['status' => 'S', 'requestID' => $request['requestID'],
                'timeStamp'=>now('UTC')->format('Y-m-d H:i:s'),
                'data' => $records->map(fn ($booking) => [
                    'facilityId' => $booking->facility_id, 'unitNumber' => $booking->unit_number,
                    'startTime' => $booking->starts_at->toIso8601String(),
                    'endTime' => $booking->ends_at->toIso8601String(),
                    'bookingStatus' => $booking->status,
                ])->all()]);
        });
    }
    private function bookingHistoryResponse($request) {
        $userId = (int) $request['userId'];
        $records = Booking::with('facility')->where('user_id', $userId)->orderByDesc('starts_at')->get();
        return Http::response(['status' => 'S', 'requestID' => $request['requestID'],
            'timeStamp' => now('UTC')->format('Y-m-d H:i:s'), 'data' => $records->map(fn ($booking) => [
                'bookingId' => $booking->id, 'userId' => $booking->user_id,
                'facilityName' => $booking->facility?->name ?? 'Facility #'.$booking->facility_id,
                'assignedUnitLabel' => $booking->assignedUnitLabel(),
                'startTime' => $booking->starts_at->copy()->setTimezone('Asia/Kuala_Lumpur')->toIso8601String(),
                'endTime' => $booking->ends_at->copy()->setTimezone('Asia/Kuala_Lumpur')->toIso8601String(),
                'bookingStatus' => $booking->status,
            ])->all()]);
    }
    private function facilityApiResponse($request) {
        preg_match('~/api/facilities/(\d+)~',$request->url(),$parts);
        $facility = Facility::find((int)($parts[1] ?? 0));
        if (!$facility) return Http::response(['status'=>'F'],404);
        $data = str_contains($request->url(), '/availability')
            ? ['facilityId'=>$facility->id,'available'=>true,'reason'=>'Available']
            : ['facilityId'=>$facility->id,'active'=>$facility->is_active,'unitCount'=>$facility->unit_count,
                'requiresUnitSelection'=>$facility->requiresUnitSelection()];
        return Http::response(['status'=>'S','requestID'=>$request['requestID'],
            'timeStamp'=>now('UTC')->format('Y-m-d H:i:s'),'data'=>$data]);
    }
    private function user(string $role='admin'): User { return User::factory()->create(['role'=>$role]); }
    private function data(array $extra=[]): array {
        return array_replace(['name'=>'Meeting Room Test','type'=>'Meeting room','capacity'=>20,'location'=>'Block C',
            'description'=>'Projector and whiteboard','is_active'=>1],$extra);
    }
    private function facility(array $extra=[]): Facility { return Facility::create($this->data($extra)); }
    private function times(): array { return [now()->addDays(2)->startOfHour(),now()->addDays(2)->startOfHour()->addHours(2)]; }
    private function booking(Facility $f, array $extra=[]): Booking {
        [$from,$to]=$this->times();
        return Booking::create(array_replace(['user_id'=>$this->user('student')->id,'facility_id'=>$f->id,
            'starts_at'=>$from,'ends_at'=>$to,'purpose'=>'Study group','status'=>'pending'],$extra));
    }
    private function headers(string $module='booking'): array {
        config(['user_management.user_api_clients.'.$module=>hash('sha256','test-'.$module)]);
        return ['Authorization'=>'Bearer test-'.$module];
    }
    private function query(array $values=[]): string { return http_build_query($values+['requestID'=>(string)Str::uuid()]); }
    private function emptySchedule(): void {
        Http::swap(new \Illuminate\Http\Client\Factory()); Http::fake(fn($r)=>
            str_contains($r->url(), '/api/facilities/') ? $this->facilityApiResponse($r)
                : (str_contains($r->url(), '/api/bookings?') ? $this->bookingHistoryResponse($r)
                : Http::response(['status'=>'S','requestID'=>$r['requestID'],
                    'timeStamp'=>now('UTC')->format('Y-m-d H:i:s'),'data'=>[]])));
    }
    public function test_admin_creates_updates_description_and_validates(): void {
        $this->actingAs($this->user())->post('/admin/facilities',$this->data())->assertSessionHasNoErrors();
        $f=Facility::firstOrFail();
        $this->patch('/admin/facilities/'.$f->id,$this->data(['description'=>'Changed description']))->assertSessionHasNoErrors();
        $this->assertSame('Changed description',$f->fresh()->description);
        $this->get('/admin/facilities/'.$f->id.'/edit')->assertOk()->assertSee('Changed description');
        $this->post('/admin/facilities',$this->data(['capacity'=>0,'name'=>'','is_active'=>'wrong']))->assertSessionHasErrors(['name','capacity','is_active']);
        $this->post('/admin/facilities',$this->data())->assertSessionHasErrors('name');
    }
    public function test_facility_types_sport_validation_and_combined_filter(): void {
        $this->actingAs($this->user());
        foreach (Facility::TYPES as $type) {
            $data = $this->data(['name' => $type.' venue', 'type' => $type,
                'capacity' => $type === 'Individual study room' ? 1 : 8]);
            if ($type === 'Sports facility') $data['sport_type'] = 'Badminton';
            $this->post('/admin/facilities', $data)->assertSessionHasNoErrors();
        }
        $this->post('/admin/facilities', $this->data(['name'=>'Missing sport','type'=>'Sports facility']))
            ->assertSessionHasErrors('sport_type');
        $this->post('/admin/facilities', $this->data(['name'=>'Wrong sport','type'=>'Sports facility','sport_type'=>'Golf']))
            ->assertSessionHasErrors('sport_type');
        $this->post('/admin/facilities', $this->data(['name'=>'Shared study','type'=>'Individual study room','capacity'=>2]))
            ->assertSessionHasErrors('capacity');
        $this->post('/admin/facilities', $this->data(['name'=>'No stale sport','sport_type'=>'Tennis']))
            ->assertSessionHasNoErrors();
        $this->assertNull(Facility::where('name','No stale sport')->firstOrFail()->sport_type);
        $this->get('/admin/facilities?type=Sports+facility&sport_type=Badminton')
            ->assertOk()->assertSee('Sports facility venue')->assertDontSee('Discussion room venue');
    }
    public function test_unit_closure_blocks_only_that_unit_and_requires_reason(): void {
        $admin = $this->user();
        $student = $this->user('student');
        $facility = $this->facility(['unit_count'=>2]);
        [$from,$to] = $this->times();
        $url = route('admin.facilities.closures.store',$facility);
        $payload = ['unit_number'=>1,'starts_at'=>$from->toIso8601String(),
            'ends_at'=>$to->toIso8601String(),'reason'=>'Electrical repair','confirm_close'=>1];
        $this->actingAs($student)->post($url,$payload)->assertForbidden();
        $this->actingAs($admin)->post($url,array_replace($payload,['reason'=>'   ']))->assertSessionHasErrors('reason');
        $this->post($url,$payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('facility_closures',1);
        $service = app(BookingService::class);
        try { $service->create($student,['facility_id'=>$facility->id,'unit_number'=>1,
                'starts_at'=>$from->toIso8601String(),'ends_at'=>$to->toIso8601String(),'purpose'=>'Study']);
            $this->fail('Closed unit accepted a booking.');
        } catch (ValidationException $error) { $this->assertArrayHasKey('facility_id',$error->errors()); }
        $other = $service->create($student,['facility_id'=>$facility->id,'unit_number'=>2,
            'starts_at'=>$from->toIso8601String(),'ends_at'=>$to->toIso8601String(),'purpose'=>'Study']);
        $this->assertSame(2,$other->unit_number);
        $this->post($url,['unit_number'=>2,'starts_at'=>$from->toIso8601String(),
            'ends_at'=>$to->toIso8601String(),'reason'=>'Another repair','confirm_close'=>1])
            ->assertSessionHasErrors('starts_at');
        $closure = $facility->closures()->firstOrFail();
        $otherFacility = $this->facility(['name'=>'Other room']);
        $this->patch(route('admin.facilities.closures.reopen',[$otherFacility,$closure]),
            ['confirm_reopen'=>1])->assertNotFound();
        $this->assertNull($closure->fresh()->reopened_at);
        $this->patch(route('admin.facilities.closures.reopen',[$facility,$closure]),
            ['confirm_reopen'=>1])->assertSessionHasNoErrors();
        $this->assertNotNull($closure->fresh()->reopened_at);
    }
    public function test_single_unit_closure_blocks_implicit_unit_and_whole_closure_cannot_overlap(): void {
        $facility = $this->facility();
        [$from,$to] = $this->times();
        $this->actingAs($this->user())->post(route('admin.facilities.closures.store',$facility),[
            'unit_number'=>1,'starts_at'=>$from->toIso8601String(),
            'ends_at'=>$to->toIso8601String(),'reason'=>'Electrical repair','confirm_close'=>1,
        ])->assertSessionHasNoErrors();
        $availability = app(FacilityAvailabilityService::class)->check($facility,$from,$to);
        $this->assertFalse($availability['available']);
        $this->post(route('admin.facilities.closures.store',$facility),[
            'starts_at'=>$from->toIso8601String(),'ends_at'=>$to->toIso8601String(),
            'reason'=>'Whole venue repair','confirm_close'=>1,
        ])->assertSessionHasErrors('starts_at');
        $this->actingAs($this->user('student'))->post(route('bookings.store'),[
            'facility_id'=>$facility->id,'starts_at'=>$from->toIso8601String(),
            'ends_at'=>$to->toIso8601String(),
        ])->assertSessionHasErrors('facility_id');
        $this->assertDatabaseCount('bookings',0);
    }
    public function test_configured_hours_and_study_capacity_are_enforced(): void {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-07 00:00:00 UTC'));
        $admin = $this->user();
        $data = $this->data(['name'=>'Study cubicles','type'=>'Individual study room',
            'capacity'=>1,'unit_count'=>2,'operating_days'=>[1],
            'opening_time'=>'09:00','closing_time'=>'12:00','slot_minutes'=>30]);
        $this->actingAs($admin)->post('/admin/facilities',$data)->assertSessionHasNoErrors();
        $facility = Facility::where('name','Study cubicles')->firstOrFail();
        $this->assertSame([1],$facility->operating_days);
        $student = $this->user('student');
        $service = app(BookingService::class);
        $make = fn ($start,$end) => $service->create($student,[
            'facility_id'=>$facility->id,'unit_number'=>1,'starts_at'=>$start,'ends_at'=>$end,'purpose'=>'Study']);
        try { $make('2026-12-08T09:00:00+08:00','2026-12-08T09:30:00+08:00');
            $this->fail('Closed day accepted a booking.');
        } catch (ValidationException $error) { $this->assertArrayHasKey('facility_id',$error->errors()); }
        $booking = $make('2026-12-14T09:00:00+08:00','2026-12-14T09:30:00+08:00');
        $this->assertSame(1,$booking->unit_number);
    }
    public function test_admin_can_replace_a_photo_and_students_can_view_it(): void {
        \Illuminate\Support\Facades\Storage::fake('local');
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jF9sAAAAASUVORK5CYII=');
        $photo = static fn () => \Illuminate\Http\UploadedFile::fake()->createWithContent('venue.png', $png);

        $this->actingAs($this->user())->post('/admin/facilities', $this->data(['photo' => $photo()]))
            ->assertSessionHasNoErrors();
        $facility = Facility::firstOrFail();
        $firstPath = $facility->photo_path;
        $disk->assertExists($firstPath);

        $url = '/admin/facilities/'.$facility->id;
        $this->post($url, $this->data(['_method' => 'PATCH']))->assertSessionHasNoErrors();
        $this->assertSame($firstPath, $facility->fresh()->photo_path);
        $this->post($url, $this->data(['_method' => 'PATCH', 'photo' => $photo()]))
            ->assertSessionHasNoErrors();
        $disk->assertMissing($firstPath);
        $disk->assertExists($facility->fresh()->photo_path);

        $photoUrl = route('facilities.photo', $facility);
        $this->actingAs($this->user('student'))->get('/facilities')->assertOk()->assertSee($photoUrl);
        $this->get(route('facilities.show', $facility))->assertOk()->assertSee($photoUrl);
        $this->get($photoUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->post($url, $this->data(['_method' => 'PATCH', 'photo' => $photo()]))->assertForbidden();
    }
    public function test_facility_photo_rejects_a_harmless_text_file(): void {
        \Illuminate\Support\Facades\Storage::fake('local');
        $text = \Illuminate\Http\UploadedFile::fake()->createWithContent('notes.txt', 'harmless text');
        $this->actingAs($this->user())->post('/admin/facilities', $this->data(['photo'=>$text]))
            ->assertSessionHasErrors('photo');
        $this->assertDatabaseCount('facilities', 0);
    }

    public function test_permissions_for_all_roles_and_guests(): void {
        $f=$this->facility(); [$from,$to]=$this->times();
        $this->get('/facilities')->assertRedirect('/login');
        $this->post('/admin/facilities',$this->data())->assertRedirect('/login');
        foreach(['student'] as $role) {
            $this->actingAs($this->user($role))->get('/facilities')->assertOk();
            $this->get('/facilities/'.$f->id)->assertOk();
            $this->post('/admin/facilities',$this->data())->assertForbidden();
            $this->patch('/admin/facilities/'.$f->id,$this->data())->assertForbidden();
            $this->delete('/admin/facilities/'.$f->id)->assertForbidden();
            $this->get('/admin/facilities/'.$f->id.'/maintenance')->assertForbidden();
            $this->post('/admin/facilities/'.$f->id.'/maintenance',['from'=>$from,'to'=>$to,'reason'=>'Repair'])->assertForbidden();
        }
    }
    public function test_archive_blocks_future_reservations_and_preserves_history(): void {
        $f=$this->facility(); $b=$this->booking($f);
        $admin=$this->user();
        $this->actingAs($admin)->delete('/admin/facilities/'.$f->id,['archive_reason'=>'No longer required','confirm_archive'=>1])->assertSessionHasErrors('facility');
        $b->update(['status'=>'cancelled']);
        $this->delete('/admin/facilities/'.$f->id,['archive_reason'=>'No longer required','confirm_archive'=>1])->assertSessionHasNoErrors();
        $this->assertSoftDeleted('facilities',['id'=>$f->id]);
        $this->assertSame('No longer required',$f->fresh()->archive_reason);
        $this->assertSame($admin->id,$f->fresh()->archived_by);
        $this->assertNotNull($f->fresh()->deleted_at);
        $this->assertSame($f->name,$b->fresh()->facility->name);
        $this->get('/facilities/'.$f->id)->assertNotFound();
        $this->get('/admin/facilities?status=archived')->assertOk()->assertSee($f->name);
        $this->get('/admin/facilities?status=archived')->assertOk()->assertSee('No longer required')
            ->assertSee($admin->name)->assertSee('facility-audit-'.$f->id);
        $this->assertDatabaseHas('bookings',['id'=>$b->id]);
        [$from,$to]=$this->times();
        $this->actingAs($this->user('student'))->post('/bookings',['facility_id'=>$f->id,'starts_at'=>$from,'ends_at'=>$to,'purpose'=>'Test'])->assertSessionHasErrors('facility_id');
    }
    public function test_archive_reason_and_confirmation_are_required_on_direct_requests(): void {
        $f=$this->facility(); $url='/admin/facilities/'.$f->id;
        $this->actingAs($this->user())->delete($url)->assertSessionHasErrors(['archive_reason','confirm_archive']);
        $this->delete($url,['archive_reason'=>'   ','confirm_archive'=>1])->assertSessionHasErrors('archive_reason');
        $this->delete($url,['archive_reason'=>'short','confirm_archive'=>1])->assertSessionHasErrors('archive_reason');
        $this->delete($url,['archive_reason'=>str_repeat('x',501),'confirm_archive'=>1])->assertSessionHasErrors('archive_reason');
        $this->assertNull($f->fresh()->deleted_at);
    }
    public function test_current_pending_and_approved_bookings_block_archive_without_changing_records(): void {
        $admin=$this->user();
        foreach(['pending','approved'] as $status) {
            $f=$this->facility(['name'=>'Current '.$status.' facility']);
            $b=$this->booking($f,['status'=>$status,'starts_at'=>now()->subMinutes(10),'ends_at'=>now()->addHour()]);
            $this->actingAs($admin)->delete('/admin/facilities/'.$f->id,
                ['archive_reason'=>'Close this active facility','confirm_archive'=>1])
                ->assertSessionHasErrors('facility');
            $this->assertNull($f->fresh()->deleted_at);
            $this->assertSame($status,$b->fresh()->status);
            $this->assertDatabaseHas('bookings',['id'=>$b->id,'facility_id'=>$f->id]);
        }
    }
    public function test_repeated_creation_and_archive_requests_do_not_duplicate_records(): void {
        $admin=$this->user();
        $this->actingAs($admin)->post('/admin/facilities',$this->data())->assertSessionHasNoErrors();
        $f=Facility::firstOrFail();
        $this->post('/admin/facilities',$this->data())->assertSessionHasErrors('name');
        $this->assertDatabaseCount('facilities',1);
        $url='/admin/facilities/'.$f->id;
        $payload=['archive_reason'=>'Duplicate request check','confirm_archive'=>1];
        $this->delete($url,$payload)->assertSessionHasNoErrors();
        $this->delete($url,$payload)->assertNotFound();
        $this->assertSoftDeleted('facilities',['id'=>$f->id]);
    }
    public function test_approved_booking_blocks_archive_and_failed_modal_reopens_with_old_input(): void {
        $f=$this->facility(); $this->booking($f,['status'=>'approved']);
        $this->actingAs($this->user())->from('/admin/facilities')->delete('/admin/facilities/'.$f->id,
            ['archive_reason'=>'Building renovation','confirm_archive'=>1,'modal'=>'facility-archive-'.$f->id])
            ->assertRedirect('/admin/facilities')->assertSessionHasErrors('facility');
        $this->get('/admin/facilities')->assertOk()->assertSee('name="reopen-modal" content="facility-archive-'.$f->id.'"',false)
            ->assertSee('Building renovation')->assertSee('Cannot archive a facility');
        $this->assertNull($f->fresh()->deleted_at);
    }
    public function test_maintenance_reason_and_facility_form_reject_invalid_direct_requests(): void {
        $f=$this->facility(); [$from,$to]=$this->times();
        $this->actingAs($this->user())->post('/admin/facilities/'.$f->id.'/maintenance',['from'=>$from,'to'=>$to,'reason'=>'  '])->assertSessionHasErrors('reason');
        $this->post('/admin/facilities',$this->data(['type'=>'Made up','capacity'=>-1]))->assertSessionHasErrors(['type','capacity']);
        $this->get('/admin/facilities')->assertOk()->assertSee('facility-add')->assertSee('facility-archive-'.$f->id);
    }
    public function test_catalogue_filters_pagination_details_and_inactive(): void {
        $f=$this->facility();
        $this->facility(['name'=>'Hidden Room','is_active'=>false]);
        $this->facility(['name'=>'Wrong Room','type'=>'Sports facility','capacity'=>5,'location'=>'Block A']);
        $this->actingAs($this->user('student'))->get('/facilities?search=Meeting&type=Meeting+room&location=Block+C&min_capacity=15')
            ->assertOk()->assertSee($f->name)->assertDontSee('Wrong Room')->assertDontSee('Hidden Room');
        $this->get('/facilities/'.$f->id)->assertOk()->assertSee($f->description)->assertSee('Choose a date');
        for($i=0;$i<14;$i++) $this->facility(['name'=>'Paged '.$i]);
        $this->get('/facilities?search=Paged')->assertOk()->assertSee('search=Paged',false)->assertSee('page=2',false);
        $this->get('/facilities?min_capacity=-1')->assertSessionHasErrors('min_capacity');
    }
    public function test_daily_slots_block_reservations_and_maintenance_and_book_in_malaysia_time(): void {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-07 00:00:00 UTC'));
        $facility = $this->facility();
        $this->booking($facility, ['starts_at' => '2026-12-07 01:30:00', 'ends_at' => '2026-12-07 02:00:00']);
        $facility->maintenancePeriods()->create([
            'starts_at' => '2026-12-07 02:00:00', 'ends_at' => '2026-12-07 03:00:00', 'reason' => 'Repairs',
        ]);

        $this->actingAs($this->user('student'));
        $page = $this->get(route('facilities.show', $facility).'?date=2026-12-07')->assertOk()
            ->assertSee('Booked')->assertSee('Maintenance')
            ->assertSee('name="date"', false)->assertDontSee('Quick booking dates');
        $page->assertDontSee('from=2026-12-07T09')->assertDontSee('from=2026-12-07T10');
        $page->assertSee('from=2026-12-07T11');

        $link = route('bookings.mine', ['facility_id' => $facility->id, 'from' => '2026-12-07T11:00', 'to' => '2026-12-07T12:00']);
        $this->get($link)->assertOk()
            ->assertSee($facility->name.' ('.$facility->location.')')
            ->assertSee('07 Dec 2026, 11:00 AM')->assertSee('07 Dec 2026, 12:00 PM')
            ->assertSee('type="hidden" name="starts_at" value="2026-12-07T11:00"', false)
            ->assertDontSee('id="facility_id"', false)->assertDontSee('type="datetime-local"', false)
            ->assertDontSee('name="purpose"', false);
        $this->get(route('bookings.mine'))->assertOk()->assertSee('Book a facility')
            ->assertDontSee('id="new-request"', false)->assertDontSee('type="datetime-local"', false);
        $this->post(route('bookings.store'), [
            'facility_id' => $facility->id, 'starts_at' => '2026-12-07T11:00', 'ends_at' => '2026-12-07T12:00',
            'malaysia_time' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', [
            'facility_id' => $facility->id, 'starts_at' => '2026-12-07 03:00:00', 'ends_at' => '2026-12-07 04:00:00',
        ]);
    }

    public function test_facility_page_uses_schedule_api_and_fails_closed_when_it_is_unavailable(): void {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-07 00:00:00 UTC'));
        $facility = $this->facility();
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(fn () => Http::response([], 503));

        $this->actingAs($this->user('student'))
            ->get(route('facilities.show', $facility).'?date=2026-12-07')
            ->assertOk()->assertSee('Unavailable')->assertDontSee('data-booking-slot');
        Http::assertSent(fn ($request) => $request['facilityId'] === $facility->id
            && \Illuminate\Support\Str::isUuid($request['requestID'])
            && $request->hasHeader('Authorization'));
    }

    public function test_booking_table_sorts_and_filters_the_requesters_bookings(): void {
        $facility = $this->facility();
        $student = $this->user('student');
        [$start, $end] = $this->times();
        $next = $this->booking($facility, ['user_id' => $student->id]);
        $history = $this->booking($facility, [
            'user_id' => $student->id, 'status' => 'cancelled', 'starts_at' => $end, 'ends_at' => $end->copy()->addHour(),
        ]);
        $other = $this->booking($this->facility(['name' => 'Another student’s venue']), [
            'starts_at' => $start->copy()->subHour(), 'ends_at' => $start,
        ]);

        $this->actingAs($student)->get(route('bookings.mine'))->assertOk()
            ->assertSeeInOrder(['#'.$next->id, '#'.$history->id])
            ->assertSee('>Cancel</button>', false)->assertDontSee('<td>#'.$other->id.'</td>', false);
        $this->get(route('bookings.mine', ['status' => 'cancelled']))->assertOk()
            ->assertSee('#'.$history->id)->assertDontSee('#'.$next->id)->assertDontSee('>Cancel</button>', false);
    }

    public function test_badminton_requires_a_court_and_hides_times_until_one_is_selected(): void {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-07 00:00:00 UTC'));
        $facility = $this->facility(['name' => 'Badminton arena', 'type' => 'Sports facility', 'unit_count' => 2]);
        $this->booking($facility, ['unit_number' => 1, 'starts_at' => '2026-12-07 01:00:00', 'ends_at' => '2026-12-07 10:00:00']);
        $this->booking($facility, ['unit_number' => 2, 'starts_at' => '2026-12-07 01:00:00', 'ends_at' => '2026-12-07 02:00:00']);
        $url = route('facilities.show', $facility);

        $page = $this->actingAs($this->user('student'))->get($url)->assertOk()
            ->assertSee('Choose a court')->assertSee('Court 1')->assertSee('Court 2')
            ->assertSee('No times available')->assertSee('8 times left')
            ->assertSee('unit=1')->assertSee('unit=2')
            ->assertDontSee('data-booking-slot');
        $document = new \DOMDocument();
        @$document->loadHTML($page->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertCount(2, $xpath->query('//*[@data-slot-controls]//*[@data-slot-unit]'));
        $this->assertCount(0, $xpath->query('//*[@data-slot-panel="availability"]//*[@data-slot-unit]'));
        $this->assertCount(1, $xpath->query('//*[@data-slot-controls]//input[@data-slot-date]'));
        $this->get($url.'?unit=1')->assertOk()->assertDontSee('data-booking-slot');
        $selectedPage = $this->get($url.'?unit=2')->assertOk()->assertSee('unit_number=2')
            ->assertDontSee('from=2026-12-07T09')->assertSee('from=2026-12-07T10');
        @$document->loadHTML($selectedPage->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertGreaterThan(0, $xpath->query('//*[@data-slot-panel="booking"]//*[@data-booking-slot]')->length);

        $selection = ['facility_id' => $facility->id, 'from' => '2026-12-07T10:00', 'to' => '2026-12-07T12:00'];
        $this->get(route('bookings.mine', $selection + ['unit_number' => 2]))->assertOk()
            ->assertSee('Badminton arena · Court 2')->assertSee('name="unit_number" value="2"', false);

        $booking = ['facility_id' => $facility->id, 'starts_at' => $selection['from'], 'ends_at' => $selection['to'], 'malaysia_time' => '1'];
        $this->post(route('bookings.store'), $booking)->assertSessionHasErrors('unit_number');
        $this->post(route('bookings.store'), $booking + ['unit_number' => 3])->assertSessionHasErrors('unit_number');
        $this->post(route('bookings.store'), $booking + ['unit_number' => 1])->assertSessionHasErrors('starts_at');
        $this->post(route('bookings.store'), $booking + ['unit_number' => 2])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', [
            'facility_id' => $facility->id, 'unit_number' => 2, 'starts_at' => '2026-12-07 02:00:00', 'ends_at' => '2026-12-07 04:00:00',
        ]);
        $this->actingAs($this->user('student'))->post(route('bookings.store'), $booking + ['unit_number' => 2])
            ->assertSessionHasErrors('starts_at');
    }

    public function test_dashboard_counts_only_the_students_own_bookings_and_links_admins_to_pending_requests(): void {
        $facility = $this->facility();
        $student = $this->user('student');
        $this->booking($facility, ['user_id' => $student->id]);
        $this->booking($facility, ['user_id' => $student->id, 'status' => 'approved']);
        $this->booking($facility);

        $this->actingAs($student)->get(route('dashboard'))->assertOk()
            ->assertSee('Book a facility')->assertDontSee('Review booking requests')
            ->assertViewHas('stats', fn ($stats) => array_column($stats, 'count') === [1, 1]);
        $this->actingAs($this->user())->get(route('dashboard'))->assertOk()
            ->assertSee('Review booking requests')->assertDontSee('Upcoming approved bookings')
            ->assertViewHas('stats', fn ($stats) => array_column($stats, 'count') === [2, 1]);
    }

    public function test_bookings_can_be_two_hours_but_no_longer(): void {
        $facility = $this->facility();
        [$start, $end] = $this->times();
        $payload = ['facility_id' => $facility->id, 'starts_at' => $start->toIso8601String()];

        $this->actingAs($this->user('student'))->post(route('bookings.store'), $payload + [
            'ends_at' => $end->copy()->addMinute()->toIso8601String(),
        ])->assertSessionHasErrors('ends_at');
        $this->assertDatabaseCount('bookings', 0);

        $this->post(route('bookings.store'), $payload + [
            'ends_at' => $end->toIso8601String(),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_availability_consumes_schedule_and_fails_closed(): void {
        $f=$this->facility(); [$from,$to]=$this->times();
        $this->emptySchedule();
        $this->assertTrue(app(FacilityAvailabilityService::class)->check($f,$from,$to)['available']);
        Http::assertSent(fn($r)=>$r['facilityId']===$f->id && $r->hasHeader('Authorization'));
        Http::swap(new \Illuminate\Http\Client\Factory()); Http::fake(fn($r)=>Http::response(['status'=>'S','requestID'=>$r['requestID'],
            'timeStamp'=>now('UTC')->format('Y-m-d H:i:s'),'data'=>[
            ['facilityId'=>$f->id,'startTime'=>$from->toIso8601String(),'endTime'=>$to->toIso8601String(),'bookingStatus'=>'pending']]]));
        $this->assertFalse(app(FacilityAvailabilityService::class)->check($f,$from,$to)['available']);
        Http::swap(new \Illuminate\Http\Client\Factory()); Http::fake(fn()=>Http::response([],503));
        $result=app(FacilityAvailabilityService::class)->check($f,$from,$to);
        $this->assertFalse($result['available']); $this->assertTrue($result['service_error']);
        Http::swap(new \Illuminate\Http\Client\Factory()); Http::fake(fn()=>Http::response(['status'=>'S','requestID'=>'wrong','data'=>[]]));
        $this->assertTrue(app(FacilityAvailabilityService::class)->check($f,$from,$to)['service_error']);
    }
    public function test_inactive_and_maintenance_availability_and_booking_recheck(): void {
        $f=$this->facility(['is_active'=>false]); [$from,$to]=$this->times(); $this->emptySchedule();
        $this->assertFalse(app(FacilityAvailabilityService::class)->check($f,$from,$to)['available']);
        $f->update(['is_active'=>true]);
        FacilityMaintenancePeriod::create(['facility_id'=>$f->id,'starts_at'=>$from,'ends_at'=>$to,'reason'=>'Repair']);
        $this->assertFalse(app(FacilityAvailabilityService::class)->check($f,$from,$to)['available']);
        $this->actingAs($this->user('student'))->post('/bookings',['facility_id'=>$f->id,'starts_at'=>$from,'ends_at'=>$to,'purpose'=>'Study'])
            ->assertSessionHasErrors('facility_id');
        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/facilities/'));
    }
    public function test_overlap_and_consecutive_bookings(): void {
        $f=$this->facility(); $b=$this->booking($f); [$from,$to]=$this->times();
        $u=$this->user('student');
        $this->actingAs($u)->post('/bookings',['facility_id'=>$f->id,'starts_at'=>$from,'ends_at'=>$to,'purpose'=>'Clash'])->assertSessionHasErrors('starts_at');
        $this->post('/bookings',['facility_id'=>$f->id,'starts_at'=>$to,'ends_at'=>$to->copy()->addHour(),'purpose'=>'Adjacent'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bookings',2);
    }
    public function test_maintenance_crud_conflicts_and_ownership(): void {
        $f=$this->facility(); $b=$this->booking($f); [$from,$to]=$this->times();
        $url='/admin/facilities/'.$f->id.'/maintenance';
        $this->actingAs($this->user())->post($url,['from'=>$from,'to'=>$to,'reason'=>'Conflict'])->assertSessionHasErrors('from');
        $this->post($url,['from'=>$to,'to'=>$to->copy()->addHour(),'reason'=>'Repair'])->assertSessionHasNoErrors();
        $m=FacilityMaintenancePeriod::firstOrFail();
        $this->get($url)->assertOk()->assertSee('Repair');
        $this->patch($url.'/'.$m->id,['from'=>$to,'to'=>$to->copy()->addHours(2),'reason'=>'Updated'])->assertSessionHasNoErrors();
        $this->assertSame('Updated',$m->fresh()->reason);
        $this->patch($url.'/'.$m->id,['from'=>$from,'to'=>$to,'reason'=>'Conflict'])->assertSessionHasErrors('from');
        $this->post($url,['from'=>$to,'to'=>$from,'reason'=>'Invalid'])->assertSessionHasErrors('to');
        $other=$this->facility(['name'=>'Other']);
        $this->delete('/admin/facilities/'.$other->id.'/maintenance/'.$m->id)->assertNotFound();
        $this->delete($url.'/'.$m->id)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('facility_maintenance_periods',0);
        $this->assertSame('pending',$b->fresh()->status);
    }
    public function test_api_auth_information_validation_missing_and_archived(): void {
        $f=$this->facility(); $query=$this->query();
        $this->getJson('/api/facilities?'.$query)->assertUnauthorized();
        $h=$this->headers();
        $this->getJson('/api/facilities?'.$query,$h)->assertOk()->assertJsonPath('data.records.0.facilityId',$f->id);
        $this->getJson('/api/facilities/'.$f->id.'?'.$query,$h)->assertOk()->assertJsonPath('data.description',$f->description);
        $this->getJson('/api/facilities?requestID=bad',$h)->assertUnprocessable()->assertJsonPath('status','F');
        $this->getJson('/api/facilities/999?'.$query,$h)->assertNotFound()->assertJsonPath('status','F');
        $this->getJson('/api/facilities?'.$query,$this->headers('facility'))->assertForbidden();
        $f->delete();
        $this->getJson('/api/facilities/'.$f->id.'?'.$query,$h)->assertNotFound();
    }
    public function test_schedule_api_contract_and_boundaries(): void {
        $f=$this->facility(); $b=$this->booking($f); [$from,$to]=$this->times();
        $h=$this->headers('facility');
        $url='/api/bookings/schedule?'.$this->query(['facilityId'=>$f->id,'from'=>$from->toIso8601String(),'to'=>$to->toIso8601String()]);
        $this->getJson($url,$h)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.facilityId',$f->id)
            ->assertJsonMissingPath('data.0.userId')->assertJsonMissingPath('data.0.purpose');
        $this->getJson('/api/bookings/schedule?'.$this->query(['facilityId'=>$f->id,'from'=>$to->toIso8601String(),'to'=>$to->copy()->addHour()->toIso8601String()]),$h)
            ->assertOk()->assertJsonCount(0,'data');
        $b->update(['status'=>'rejected']);
        $this->getJson($url,$h)->assertOk()->assertJsonCount(0,'data');

    }
    public function test_availability_api_success_failure_and_dates(): void {
        $f=$this->facility(); [$from,$to]=$this->times(); $h=$this->headers(); $this->emptySchedule();
        $url='/api/facilities/'.$f->id.'/availability?'.$this->query(['from'=>$from->toIso8601String(),'to'=>$to->toIso8601String()]);
        $this->getJson($url,$h)->assertOk()->assertJsonPath('data.available',true);
        Http::swap(new \Illuminate\Http\Client\Factory()); Http::fake(fn()=>Http::response([],500));
        $this->getJson($url,$h)->assertStatus(503)->assertJsonPath('data.available',false);
        $this->getJson('/api/facilities/'.$f->id.'/availability?'.$this->query(['from'=>'bad','to'=>'bad']),$h)->assertUnprocessable();
        $this->getJson('/api/facilities/'.$f->id.'/availability?'.$this->query(['from'=>$to,'to'=>$from]),$h)->assertUnprocessable();
        $this->getJson('/api/facilities/'.$f->id.'/availability?'.$this->query(['from'=>'2000-01-01','to'=>'2000-01-02']),$h)->assertUnprocessable();
    }
    public function test_approval_notifications_and_cancel_regression(): void {
        $f=$this->facility(); $b=$this->booking($f);
        $this->actingAs($this->user())->patch('/admin/bookings/'.$b->id,['status'=>'approved'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('booking_notifications',['booking_id'=>$b->id]);
        $this->actingAs(User::find($b->user_id))->patch('/bookings/'.$b->id.'/cancel')->assertSessionHasNoErrors();
        $this->assertSame('cancelled',$b->fresh()->status);
        $this->actingAs($this->user())->patch('/admin/bookings/'.$b->id,['status'=>'approved'])->assertSessionHasErrors('booking');
    }
}
