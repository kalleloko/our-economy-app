<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Group;
use App\Models\User;

class GroupController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('groups/index')->with([
            'groups' => [
                'rows' => $this->get_all_groups_table(),
                'headings' => $this->get_table_headings(),
            ],
            'users' => User::all(),
        ]);
    }

    private function get_all_groups_table(): array
    {
        $res = [];
        foreach (Group::all() as $group) {
            $res[] = [
                'columns' => [
                    'name' => $group->name,
                    'users' => $group->users->implode(function ($user, int $key) {
                        return $user->name . ' (' . $user->pivot->share * 100 . '%)';
                    }, '<br/>'),
                    'actions' => '<a href="' . route('groups.show', $group) . '">Redigera</a> | <form class="d-inline" action="' . route('groups.destroy', $group) . '" method="POST">' . csrf_field() .  method_field('delete') . '<input type="submit" class="btn btn-link" value="Ta bort" /></form>'
                ]
            ];
        }
        return $res;
    }
    private function get_table_headings(): array
    {
        return [
            'name' => 'Namn',
            'users' => 'Medlemmar',
            'actions' => 'Åtgärder'
        ];
    }

    /**
     * Show the form for creating a new resource.
     */
    // public function create()
    // {
    //     return view('groups');
    // }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // dd($request->input());
        $request->validate([
            'name' => 'required',
            'users' => 'required|min:1'
        ]);
        $users = [];
        $share_sum = 0;
        foreach ($request->input('users') as $user_id) {
            $share = (int) $request->input('share')[$user_id];
            $share_sum += $share;
            $users[(int) $user_id] = [
                'share' => $share,
            ];
        }
        foreach ($users as $id => $user) {
            $users[$id] = [
                'share' => $user['share'] / $share_sum,
            ];
        }
        try {
            Group::create([
                'name' => $request->input('name')
            ])
                ->users()
                ->attach($users);
        } catch (\Throwable $th) {
            // session()->flashInput($request->input());
            return redirect()->route('groups.index')->withInput()->withErrors([
                'name' => $th->getMessage()
            ]);
        }
        return $this->index()->with('success', 'Gruppen skapad.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Group $group)
    {
        dump($group, request());
        return view('groups/group');
    }

    /**
     * Show the form for editing the specified resource.
     */
    // public function edit(string $id)
    // {
    //     //
    // }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Group $group)
    {
        dump($group);
        return view('groups/index')->with('success', 'Gruppen uppdaterad.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Group $group)
    {
        $group->delete();
        return $this->index()->with('success', 'Gruppen borttagen.');
    }
}
