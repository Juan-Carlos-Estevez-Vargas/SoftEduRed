<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Panel de inicio: cada persona ve solo los estudiantes que le corresponden. */
class PanelController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $students = Student::query()
            ->visibleTo($user)
            ->with(['user', 'course'])
            ->limit(50)
            ->get();

        return view('panel', [
            'user' => $user,
            'roles' => $user->roles()->wherePivot('is_active', true)->get(),
            'students' => $students,
        ]);
    }
}
