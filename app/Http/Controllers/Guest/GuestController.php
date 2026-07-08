<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use Illuminate\Http\Request;

class GuestController extends Controller
{
    public function store(Request $request){
        $data = $request->validate([
            'name' => ['required', 'string'],
            'role' => ['required', 'string', 'in:student,faculty,visitor'],
            'user_id' => ['nullable', 'integer', 'exists:users,id']
        ]);

        // If user_id is provided, try to find an existing guest for this user
        if (isset($data['user_id'])) {
            $guest = Guest::updateOrCreate(
                ['user_id' => $data['user_id']],
                ['name' => $data['name'], 'role' => $data['role']]
            );
        } else {
            $guest = Guest::create($data);
        }

        return response()->json($guest);
    }

}
