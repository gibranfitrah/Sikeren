<?php

use App\Support\SimpatiRoles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class SimpatiAdminRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Menetapkan daftar resmi role admin SIKEREN / SIMPATI BPS Prov. Sultra:
     * - Super Admin: Fatchur Rochman (fatoer), Muhammad Rizal Karim (rizal)
     * - Admin SDM: Ardiman Adami, La Ode Haerul Saleh Wahid
     * - Admin PST: Arizka Selviana, Suci Safitriani
     * - Admin PPID: Wa Ode Vitria Astika Sari, Ardin Jani
     * - Admin Satpam: Irma Suryani, Emmanuella Caesarah Agatha Sumenge
     * - Admin CS: Irma Suryani, Emmanuella Caesarah Agatha Sumenge
     * - Admin Ruangan: Irma Suryani, Fitharia Susiyanti
     * - Admin Zoom: Rian Alfa Nurfalah, Ardin Jani
     */
    public function run()
    {
        if (!Schema::hasTable('simpati_admin_roles')) {
            return;
        }

        SimpatiRoles::seedOfficialRoles(true);
    }
}
