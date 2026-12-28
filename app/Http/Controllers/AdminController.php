<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Admin\EnsuresAdminSchema;
use App\Http\Controllers\Concerns\Admin\ManagesAdminDashboardAndTutor;
use App\Http\Controllers\Concerns\Admin\ManagesJadwalAndPeserta;
use App\Http\Controllers\Concerns\Admin\ManagesKeluarga;
use App\Http\Controllers\Concerns\Admin\ManagesKredensialKeluarga;
use App\Http\Controllers\Concerns\Admin\ManagesOrangTuaAndKontak;
use App\Http\Controllers\Concerns\Admin\ManagesPaketBelajar;
use App\Http\Controllers\Concerns\Admin\ManagesProgramKelas;
use App\Http\Controllers\Concerns\Admin\ManagesSiswa;

/**
 * Controller utama panel Admin Raccer.
 *
 * Logika domain dipecah ke dalam trait pada namespace Concerns\Admin
 * agar tetap ringkas tanpa mengubah signature route maupun perilaku.
 */
class AdminController extends Controller
{
    use EnsuresAdminSchema;
    use ManagesAdminDashboardAndTutor;
    use ManagesJadwalAndPeserta;
    use ManagesKeluarga;
    use ManagesKredensialKeluarga;
    use ManagesOrangTuaAndKontak;
    use ManagesPaketBelajar;
    use ManagesProgramKelas;
    use ManagesSiswa;
}
