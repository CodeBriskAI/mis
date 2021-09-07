<?php

namespace App\Http\Controllers;

use App\Models\Teammate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\View\View;


class PayrollController extends Controller
{

    /**
     * @param $id
     * @param Teammate $teammate
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     * @throws AuthorizationException
     */
    public function edit($id, Teammate $teammate)
    {
        $this->authorize('index', $teammate);
        $teammate = Teammate::find($id);
        return view('payroll.edit', compact('teammate'));
    }

    /**
     * @param Request $request
     * @param $id
     * @param Teammate $teammate
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     * @throws AuthorizationException
     */
    public function update(Request $request, $id, Teammate $teammate)
    {
        $this->authorize('index', $teammate);
        Teammate::find($id)->update($request->all());
        return redirect('teammates')->with('status', 'Payroll updated!');
    }
}
