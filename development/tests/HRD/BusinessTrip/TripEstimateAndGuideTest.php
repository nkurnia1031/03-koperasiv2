<?php

declare(strict_types=1);

namespace Tests\HRD\BusinessTrip;

use app\HRD\Modules\BusinessTrip\Services\TripEstimateCalculator;
use app\HRD\Modules\Guide\GuideCatalog;
use PHPUnit\Framework\TestCase;

final class TripEstimateAndGuideTest extends TestCase
{
    /** @return list<object> */
    private function sampleDefaults(): array
    {
        return [
            (object) ['code' => 'transport', 'label' => 'Transport', 'category' => 'transport', 'amount_idr' => 250000, 'unit' => 'trip', 'role_code' => null, 'booking_mode' => 'self_reimburse', 'receipt_required' => 1, 'active' => 1],
            (object) ['code' => 'daily_allowance', 'label' => 'Daily allowance', 'category' => 'allowance', 'amount_idr' => 100000, 'unit' => 'day', 'role_code' => null, 'booking_mode' => 'self_reimburse', 'receipt_required' => 0, 'active' => 1],
            (object) ['code' => 'hotel_employee', 'label' => 'Hotel Karyawan', 'category' => 'hotel', 'amount_idr' => 650000, 'unit' => 'night', 'role_code' => 'employee', 'booking_mode' => 'office', 'receipt_required' => 0, 'active' => 1],
            (object) ['code' => 'hotel_manager', 'label' => 'Hotel Manager', 'category' => 'hotel', 'amount_idr' => 750000, 'unit' => 'night', 'role_code' => 'manager', 'booking_mode' => 'office', 'receipt_required' => 0, 'active' => 1],
            (object) ['code' => 'hotel_officer_supervisor', 'label' => 'Hotel Pengurus/Pengawas', 'category' => 'hotel', 'amount_idr' => 1000000, 'unit' => 'night', 'role_code' => 'pengurus_pengawas', 'booking_mode' => 'office', 'receipt_required' => 0, 'active' => 1],
            (object) ['code' => 'air_economy', 'label' => 'Pesawat kelas ekonomi', 'category' => 'airfare', 'amount_idr' => null, 'unit' => 'ticket', 'role_code' => null, 'booking_mode' => 'office', 'receipt_required' => 1, 'active' => 1],
            (object) ['code' => 'laundry', 'label' => 'Laundry', 'category' => 'laundry', 'amount_idr' => 25000, 'unit' => 'claim', 'role_code' => null, 'booking_mode' => 'self_reimburse', 'receipt_required' => 1, 'active' => 1],
            (object) ['code' => 'inactive_fee', 'label' => 'Biaya Nonaktif', 'category' => 'other', 'amount_idr' => 999000, 'unit' => 'trip', 'role_code' => null, 'booking_mode' => 'self_reimburse', 'receipt_required' => 0, 'active' => 0],
        ];
    }

    public function testResolveEmployeeTierMapsRolesCorrectly(): void
    {
        self::assertSame('employee', TripEstimateCalculator::resolveEmployeeTier(['employee']));
        self::assertSame('manager', TripEstimateCalculator::resolveEmployeeTier(['employee', 'manager']));
        self::assertSame('pengurus_pengawas', TripEstimateCalculator::resolveEmployeeTier(['bendahara']));
        self::assertSame('pengurus_pengawas', TripEstimateCalculator::resolveEmployeeTier(['ketua']));
    }

    public function testEstimateSeparatesEmployeeReimbursementFromOfficeBookedHotelForOneDayAndMultiDayTrips(): void
    {
        $defaults = $this->sampleDefaults();

        $oneDay = TripEstimateCalculator::estimate($defaults, 1, 0, 'employee');
        self::assertSame(375000.0, $oneDay['reimburse_estimate_idr']);
        self::assertSame(0.0, $oneDay['office_booked_estimate_idr']);
        self::assertSame(375000.0, $oneDay['total_trip_estimate_idr']);

        $threeDaysEmployee = TripEstimateCalculator::estimate($defaults, 3, 2, 'employee');
        self::assertSame(575000.0, $threeDaysEmployee['reimburse_estimate_idr']);
        self::assertSame(1300000.0, $threeDaysEmployee['office_booked_estimate_idr']);
        self::assertSame(['hotel_employee'], array_column($threeDaysEmployee['office_items'], 'code'));

        $threeDaysManager = TripEstimateCalculator::estimate($defaults, 3, 2, 'manager');
        self::assertSame(575000.0, $threeDaysManager['reimburse_estimate_idr']);
        self::assertSame(1500000.0, $threeDaysManager['office_booked_estimate_idr']);
        self::assertSame(['hotel_manager'], array_column($threeDaysManager['office_items'], 'code'));
    }

    public function testBusinessTripReimbursementGuideExistsInCatalog(): void
    {
        $guide = GuideCatalog::find('hrd-business-trip-reimburse');
        self::assertIsArray($guide);
        self::assertSame('HRD-BusinessTrip?tab=reimburse', $guide['route']);
        self::assertGreaterThanOrEqual(5, count($guide['steps'] ?? []));
        self::assertNotEmpty($guide['tips'] ?? []);
        self::assertSame(
            'assets/guides/hrd-business-trip-reimburse/panduan-dinas-reimburse.mp4',
            $guide['video']['src'] ?? null
        );
    }
}
