<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;

class HomeController extends Controller
{
    public function index(): void
    {
        if (isset($_SESSION['user'])) {
            redirect('dashboard');
        }
        redirect('login');
    }
}