<?php

namespace App\Http\Controllers;

use App\Models\Increment;
use App\Models\Teammate;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncrementsController extends Controller
{


    /**
     * @param $teammate
     * @return View
     */
    public function index($teammate)
    {
        $teammate = Teammate::find($teammate);
        return view('increments.index', compact('teammate'));
    }

    /**
     * @param $teammate
     * @return View
     */
    public function create($teammate)
    {
        $teammate = Teammate::find($teammate);
        $increment = new Increment();
        $increment->increment_date = Carbon::now();
        $increment->amount = 0.00;

        return view('increments.create', compact('teammate', 'increment'));
    }

    /**
     * @param Request $request
     * @param $teammate
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request, $teammate)
    {
        $teammate = Teammate::find($teammate);
        $teammate->increments()->save(new Increment($request->all()));
        return redirect()->route('increments.index', ['teammate' => $teammate->id])->with('status', 'Increment created!');
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return mixed
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return mixed
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return mixed
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return mixed
     */
    public function destroy($id)
    {
        //
    }
}
