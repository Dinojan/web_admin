<?php
// app/controllers/DashboardController.php
class DashboardController extends Controller
{
    public function __construct()
    {
        // Optional: enforce login check
        // if (!$this->isLoggedIn()) {
        //     $this->redirect('auth/login');
        // }
    }

    public function index()
    {
        $data = [
            'title' => 'Dashboard',
            'message' => 'Welcome to your dashboard!'
        ];

        $this->view('dashboard/index', $data);
    }

    public function profile()
    {
        $data = [
            'title' => 'Profile',
            'user' => [
                'name' => 'John Doe',
                'email' => 'john@example.com'
            ]
        ];

        $this->view('dashboard/profile', $data);
    }
}