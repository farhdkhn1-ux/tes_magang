<?php

namespace Database\Seeders;

use App\Models\Coa;
use App\Models\CoaCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin Keuangan',
                'password' => Hash::make('password'),
            ]
        );

        $categoriesData = [
            ['name' => 'Salary', 'type' => CoaCategory::TYPE_INCOME],
            ['name' => 'Other Income', 'type' => CoaCategory::TYPE_INCOME],
            ['name' => 'Family Expense', 'type' => CoaCategory::TYPE_EXPENSE],
            ['name' => 'Transport Expense', 'type' => CoaCategory::TYPE_EXPENSE],
            ['name' => 'Meal Expense', 'type' => CoaCategory::TYPE_EXPENSE],
        ];

        $categories = [];
        foreach ($categoriesData as $item) {
            $categories[$item['name']] = CoaCategory::updateOrCreate(
                ['user_id' => $admin->id, 'name' => $item['name']],
                ['type' => $item['type']]
            );
        }

        $coasData = [
            ['code' => '401', 'name' => 'Gaji Karyawan', 'category' => 'Salary'],
            ['code' => '402', 'name' => 'Gaji Ketua MPR', 'category' => 'Salary'],
            ['code' => '403', 'name' => 'Profit Trading', 'category' => 'Other Income'],
            ['code' => '601', 'name' => 'Biaya Sekolah', 'category' => 'Family Expense'],
            ['code' => '602', 'name' => 'Bensin', 'category' => 'Transport Expense'],
            ['code' => '603', 'name' => 'Parkir', 'category' => 'Transport Expense'],
            ['code' => '604', 'name' => 'Makan Siang', 'category' => 'Meal Expense'],
            ['code' => '605', 'name' => 'Makan Pokok Bulanan', 'category' => 'Meal Expense'],
        ];

        $coas = [];
        foreach ($coasData as $item) {
            $coas[$item['code']] = Coa::updateOrCreate(
                ['user_id' => $admin->id, 'code' => $item['code']],
                [
                    'name' => $item['name'],
                    'coa_category_id' => $categories[$item['category']]->id,
                ]
            );
        }

        if (! Transaction::where('user_id', $admin->id)->whereBetween('transaction_date', ['2022-01-01', '2022-12-31'])->exists()) {
            $transactions2022 = [
                // 2022-01: Salary 12.000.000, Other Income 5.500.000, Family 500.000, Transport 200.000, Meal 150.000
                ['date' => '2022-01-05', 'code' => '401', 'desc' => 'Gaji Karyawan Januari 2022', 'debit' => 0, 'credit' => 5000000],
                ['date' => '2022-01-10', 'code' => '402', 'desc' => 'Gaji Ketua MPR Januari 2022', 'debit' => 0, 'credit' => 7000000],
                ['date' => '2022-01-15', 'code' => '403', 'desc' => 'Profit Trading Saham Januari', 'debit' => 0, 'credit' => 5500000],
                ['date' => '2022-01-12', 'code' => '601', 'desc' => 'SPP Sekolah Januari 2022', 'debit' => 500000, 'credit' => 0],
                ['date' => '2022-01-18', 'code' => '602', 'desc' => 'Isi Bensin Motor & Mobil', 'debit' => 150000, 'credit' => 0],
                ['date' => '2022-01-20', 'code' => '603', 'desc' => 'Biaya Parkir Bulanan', 'debit' => 50000, 'credit' => 0],
                ['date' => '2022-01-22', 'code' => '604', 'desc' => 'Makan Siang Kantor', 'debit' => 50000, 'credit' => 0],
                ['date' => '2022-01-25', 'code' => '605', 'desc' => 'Belanja Bahan Makanan Pokok', 'debit' => 100000, 'credit' => 0],

                // 2022-02: Salary 12.000.000, Other Income 6.000.000, Family 3.500.000, Transport 250.000, Meal 300.000
                ['date' => '2022-02-05', 'code' => '401', 'desc' => 'Gaji Karyawan Februari 2022', 'debit' => 0, 'credit' => 5000000],
                ['date' => '2022-02-10', 'code' => '402', 'desc' => 'Gaji Ketua MPR Februari 2022', 'debit' => 0, 'credit' => 7000000],
                ['date' => '2022-02-16', 'code' => '403', 'desc' => 'Profit Trading Saham Februari', 'debit' => 0, 'credit' => 6000000],
                ['date' => '2022-02-11', 'code' => '601', 'desc' => 'Biaya Daftar Ulang & SPP Sekolah', 'debit' => 3500000, 'credit' => 0],
                ['date' => '2022-02-17', 'code' => '602', 'desc' => 'Isi Bensin Februari', 'debit' => 200000, 'credit' => 0],
                ['date' => '2022-02-19', 'code' => '603', 'desc' => 'Parkir Kantor Februari', 'debit' => 50000, 'credit' => 0],
                ['date' => '2022-02-21', 'code' => '604', 'desc' => 'Makan Siang Februari', 'debit' => 100000, 'credit' => 0],
                ['date' => '2022-02-24', 'code' => '605', 'desc' => 'Belanja Pokok Bulanan Februari', 'debit' => 200000, 'credit' => 0],

                // 2022-03: Salary 12.000.000, Other Income 3.500.000, Family 4.500.000, Transport 225.000, Meal 175.000
                ['date' => '2022-03-05', 'code' => '401', 'desc' => 'Gaji Karyawan Maret 2022', 'debit' => 0, 'credit' => 5000000],
                ['date' => '2022-03-10', 'code' => '402', 'desc' => 'Gaji Ketua MPR Maret 2022', 'debit' => 0, 'credit' => 7000000],
                ['date' => '2022-03-15', 'code' => '403', 'desc' => 'Profit Trading Saham Maret', 'debit' => 0, 'credit' => 3500000],
                ['date' => '2022-03-12', 'code' => '601', 'desc' => 'Biaya Kegiatan & SPP Sekolah', 'debit' => 4500000, 'credit' => 0],
                ['date' => '2022-03-18', 'code' => '602', 'desc' => 'Isi Bensin Maret', 'debit' => 175000, 'credit' => 0],
                ['date' => '2022-03-20', 'code' => '603', 'desc' => 'Parkir Kantor Maret', 'debit' => 50000, 'credit' => 0],
                ['date' => '2022-03-22', 'code' => '604', 'desc' => 'Makan Siang Maret', 'debit' => 75000, 'credit' => 0],
                ['date' => '2022-03-26', 'code' => '605', 'desc' => 'Belanja Pokok Bulanan Maret', 'debit' => 100000, 'credit' => 0],
            ];

            foreach ($transactions2022 as $row) {
                Transaction::create([
                    'user_id' => $admin->id,
                    'transaction_date' => $row['date'],
                    'coa_id' => $coas[$row['code']]->id,
                    'description' => $row['desc'],
                    'debit' => $row['debit'],
                    'credit' => $row['credit'],
                ]);
            }
        }

        $months2026 = [
            '01' => ['label' => 'Januari', '401' => 6000000, '402' => 8000000, '403' => 4200000, '601' => 1500000, '602' => 300000, '603' => 75000, '604' => 450000, '605' => 1200000],
            '02' => ['label' => 'Februari', '401' => 6000000, '402' => 8000000, '403' => 3800000, '601' => 1500000, '602' => 275000, '603' => 70000, '604' => 400000, '605' => 1150000],
            '03' => ['label' => 'Maret', '401' => 6000000, '402' => 8000000, '403' => 5100000, '601' => 2200000, '602' => 320000, '603' => 80000, '604' => 480000, '605' => 1300000],
            '04' => ['label' => 'April', '401' => 6000000, '402' => 8000000, '403' => 4600000, '601' => 1800000, '602' => 290000, '603' => 75000, '604' => 420000, '605' => 1250000],
            '05' => ['label' => 'Mei', '401' => 6500000, '402' => 8000000, '403' => 5400000, '601' => 1500000, '602' => 310000, '603' => 85000, '604' => 460000, '605' => 1200000],
            '06' => ['label' => 'Juni', '401' => 6500000, '402' => 8000000, '403' => 4900000, '601' => 3800000, '602' => 340000, '603' => 90000, '604' => 500000, '605' => 1350000],
            '07' => ['label' => 'Juli', '401' => 6500000, '402' => 8000000, '403' => 6200000, '601' => 4200000, '602' => 300000, '603' => 80000, '604' => 475000, '605' => 1250000],
            '08' => ['label' => 'Agustus', '401' => 6500000, '402' => 8000000, '403' => 4400000, '601' => 1600000, '602' => 285000, '603' => 75000, '604' => 440000, '605' => 1200000],
            '09' => ['label' => 'September', '401' => 6500000, '402' => 8500000, '403' => 5800000, '601' => 1900000, '602' => 315000, '603' => 85000, '604' => 460000, '605' => 1300000],
            '10' => ['label' => 'Oktober', '401' => 6500000, '402' => 8500000, '403' => 6100000, '601' => 2100000, '602' => 330000, '603' => 90000, '604' => 490000, '605' => 1350000],
            '11' => ['label' => 'November', '401' => 6500000, '402' => 8500000, '403' => 5300000, '601' => 2500000, '602' => 310000, '603' => 85000, '604' => 470000, '605' => 1280000],
            '12' => ['label' => 'Desember', '401' => 7000000, '402' => 8500000, '403' => 6500000, '601' => 3200000, '602' => 350000, '603' => 100000, '604' => 525000, '605' => 1450000],
        ];

        foreach ($months2026 as $m => $v) {
            $label = $v['label'];
            $rows = [
                ['date' => "2026-{$m}-01", 'code' => '401', 'desc' => "Gaji Karyawan {$label} 2026", 'debit' => 0, 'credit' => $v['401']],
                ['date' => "2026-{$m}-02", 'code' => '402', 'desc' => "Gaji Ketua MPR {$label} 2026", 'debit' => 0, 'credit' => $v['402']],
                ['date' => "2026-{$m}-03", 'code' => '403', 'desc' => "Profit Trading {$label} 2026", 'debit' => 0, 'credit' => $v['403']],
                ['date' => "2026-{$m}-03", 'code' => '601', 'desc' => "Biaya Sekolah {$label} 2026", 'debit' => $v['601'], 'credit' => 0],
                ['date' => "2026-{$m}-04", 'code' => '602', 'desc' => "Bensin Operasional {$label} 2026", 'debit' => $v['602'], 'credit' => 0],
                ['date' => "2026-{$m}-04", 'code' => '603', 'desc' => "Biaya Parkir {$label} 2026", 'debit' => $v['603'], 'credit' => 0],
                ['date' => "2026-{$m}-05", 'code' => '604', 'desc' => "Makan Siang {$label} 2026", 'debit' => $v['604'], 'credit' => 0],
                ['date' => "2026-{$m}-05", 'code' => '605', 'desc' => "Belanja Pokok Bulanan {$label} 2026", 'debit' => $v['605'], 'credit' => 0],
            ];

            foreach ($rows as $row) {
                Transaction::firstOrCreate(
                    [
                        'user_id' => $admin->id,
                        'transaction_date' => $row['date'],
                        'coa_id' => $coas[$row['code']]->id,
                        'description' => $row['desc'],
                    ],
                    [
                        'debit' => $row['debit'],
                        'credit' => $row['credit'],
                    ]
                );
            }
        }
    }
}
