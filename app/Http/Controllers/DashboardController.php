<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $authenticatedUser = Auth::user();

        // Se for ADMIN, ele vê estatísticas do sistema
        if ($authenticatedUser->role === 'admin') {
            $dashboardStats = [
                'total_users' => User::count(),
                'active_users' => User::where('active', true)->count(),
                'pending_users' => User::where('active', false)->count(),
            ];
        }

        // Todos (Admin e User) vêem estatísticas da sua própria agenda
        $dashboardStats['total_contacts'] = $authenticatedUser->contacts()->count();
        $dashboardStats['pessoal'] = $authenticatedUser->contacts()->where('type', 'Pessoal')->count();
        $dashboardStats['trabalho'] = $authenticatedUser->contacts()->where('type', 'Trabalho')->count();

        return view('dashboard', ['stats' => $dashboardStats]);
    }
}
