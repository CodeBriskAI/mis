<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamMatesRequest;
use App\Models\Teammate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TeammatesController extends Controller
{


    /**
     * @param Teammate $teammate
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function index(Teammate $teammate)
    {
        $teammates= $teammate->active()->get();
        return view('teammates.index',compact('teammates'));
    }

    /**
     * @param Teammate $teammate
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function create(Teammate $teammate)
    {
        return view('teammates.create',compact('teammate'));
    }

    /**
     * @param TeamMatesRequest $request
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function store(TeamMatesRequest $request)
    {
        $request->merge([
            'date_of_joining'=>Carbon::now(),
            'designation' => 'Software Engineer',
            'no_of_leaves' => 20,
            'basic_pay' => '5000.00',
            'months_of_increment' => 6,
            'months_of_confirmation' => 3,
        ]);
        $teammate = Teammate::create($request->all());
        $user = [
            'name' => $request->full_name.' '.$request->father_name,
            'email'=> $request->email,
            'password' => bcrypt('123456'),
            'role' => 'developer',
            'teammate_id' => $teammate->id
        ];

        User::create($user);
        return redirect('teammates')->with('status', 'Teammate created!');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return mixed
     */
    public function show($id)
    {
        //
    }

    /**
     * @param $id
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function edit($id)
    {
        $teammate=Teammate::find($id);
        return view('teammates.edit',compact('teammate'));
    }

    /**
     * @param TeamMatesRequest $request
     * @param $id
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function update(TeamMatesRequest $request, $id)
    {
        Teammate::find($id)->update($request->all());
        return redirect('teammates')->with('status', 'Teammate updated!');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return mixed
     */
    public function destroy($id)
    {
        //
    }
}
