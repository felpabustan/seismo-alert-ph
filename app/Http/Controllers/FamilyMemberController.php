<?php

namespace App\Http\Controllers;

use App\Http\Requests\FamilyMemberRequest;
use App\Models\FamilyMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FamilyMemberController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('FamilyMembers/Index', [
            'familyMembers' => $request->user()
                ->familyMembers()
                ->orderBy('name')
                ->get(),
            'maxFamilyMembers' => config('seismo.max_family_members', 10),
        ]);
    }

    public function store(FamilyMemberRequest $request): RedirectResponse
    {
        $user = $request->user();
        $max = config('seismo.max_family_members', 10);

        if ($user->familyMembers()->count() >= $max) {
            return back()->withErrors([
                'name' => "You can only register up to {$max} family members.",
            ]);
        }

        $user->familyMembers()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Family member added.')]);

        return to_route('family-members.index');
    }

    public function update(FamilyMemberRequest $request, FamilyMember $familyMember): RedirectResponse
    {
        $this->authorizeFamilyMember($request, $familyMember);

        $familyMember->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Family member updated.')]);

        return to_route('family-members.index');
    }

    public function destroy(Request $request, FamilyMember $familyMember): RedirectResponse
    {
        $this->authorizeFamilyMember($request, $familyMember);

        $familyMember->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Family member removed.')]);

        return to_route('family-members.index');
    }

    protected function authorizeFamilyMember(Request $request, FamilyMember $familyMember): void
    {
        abort_unless($familyMember->user_id === $request->user()->id, 403);
    }
}
