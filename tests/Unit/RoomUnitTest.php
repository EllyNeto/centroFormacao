<?php

namespace Tests\Unit;

use App\Models\Room;
use Illuminate\Database\Eloquent\SoftDeletes;
use PHPUnit\Framework\TestCase;

class RoomUnitTest extends TestCase
{
    public function test_room_table_name_is_rooms(): void
    {
        $room = new Room;

        $this->assertSame('rooms', $room->getTable());
    }

    public function test_room_fillable_attributes(): void
    {
        $room = new Room;

        $this->assertEquals([
            'name',
            'course_id',
            'teacher_id',
            'classroom_id',
            'max_capacity',
            'status',
            'shift',
            'start_time',
            'end_time',
            'start_date',
            'end_date',
            'days_of_week',
        ], $room->getFillable());
    }

    public function test_room_uses_soft_deletes_and_casts(): void
    {
        $room = new Room;
        $casts = $room->getCasts();

        $this->assertContains(SoftDeletes::class, class_uses_recursive(Room::class));
        $this->assertSame('integer', $casts['max_capacity']);
        $this->assertSame('date', $casts['start_date']);
        $this->assertSame('date', $casts['end_date']);
        $this->assertSame('array', $casts['days_of_week']);
        $this->assertSame('datetime', $casts['deleted_at']);
    }

    public function test_room_seat_calculations_with_loaded_relations(): void
    {
        $room = new Room(['max_capacity' => 20]);
        $room->setRelation('students', collect([1, 2, 3, 4, 5]));
        $room->setRelation('registrations', collect());

        $this->assertSame(5, $room->occupiedSeats());
        $this->assertSame(15, $room->availableSeats());
        $this->assertSame(25, $room->occupancyPercentage());
    }

    public function test_room_seat_calculations_handle_zero_capacity_and_overflow(): void
    {
        $emptyRoom = new Room(['max_capacity' => 0]);
        $emptyRoom->setRelation('students', collect());
        $emptyRoom->setRelation('registrations', collect());

        $this->assertSame(0, $emptyRoom->occupiedSeats());
        $this->assertSame(0, $emptyRoom->availableSeats());
        $this->assertSame(0, $emptyRoom->occupancyPercentage());

        $fullRoom = new Room(['max_capacity' => 2]);
        $fullRoom->setRelation('students', collect());
        $fullRoom->setRelation('registrations', collect([1, 2, 3]));

        $this->assertSame(3, $fullRoom->occupiedSeats());
        $this->assertSame(0, $fullRoom->availableSeats());
        $this->assertSame(100, $fullRoom->occupancyPercentage());
    }
}
