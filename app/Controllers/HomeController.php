<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Models\Setting;

class HomeController extends Controller
{
    public function index(): void
    {
        if (isset($_SESSION['user'])) {
            redirect('dashboard');
        }
        $appName = Setting::get('app.name', 'S&I IT Partners');
        $tagline = Setting::get('app.tagline', 'SIWES Training Management System');
        $this->view('home', [
            'pageTitle' => $appName,
            'appName'   => $appName,
            'tagline'   => $tagline,
        ], null); // null layout = no sidebar/topbar
    }
}