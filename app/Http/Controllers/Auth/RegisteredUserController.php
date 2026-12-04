<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Roles\RoleCatalog;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register', [
            'roleOptions' => collect(RoleCatalog::creatableRoles())
                ->map(fn (array $role) => [
                    'value' => $role['key'],
                    'label' => $role['label'],
                    'portal' => $role['portal'],
                ])
                ->sortBy('label')
                ->values(),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'               => ['required', 'string', 'max:255'],
            'prenom'             => ['nullable', 'string', 'max:255'],
            'email'              => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'role'               => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(RoleCatalog::creatableRoles()))],
            'phone'              => ['nullable', 'string', 'max:50'],
            'ville'              => ['nullable', 'string', 'max:255'],
            'adresse'            => ['nullable', 'string', 'max:1000'],
            'matricule_fiscale'  => ['nullable', 'string', 'max:255'],
            'company'            => ['nullable', 'string', 'max:255'],
            'password'           => ['required', 'confirmed', Rules\Password::defaults()],
            // Photos documents (optionnel à l'inscription)
            'cin_face_photo'     => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'cin_back_photo'     => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'patente_photo'      => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $fullName = trim(implode(' ', array_filter([
            trim((string) $request->input('name')),
            trim((string) $request->input('prenom')),
        ])));
        $role = trim((string) $request->input('role'));

        // Les expéditeurs sont mis en attente de validation commerciale
        $isShipperRole = in_array($role, ['expediteur', 'shipper'], true);

        // Stocker les photos documents si fournies
        $cinFacePath  = $request->hasFile('cin_face_photo')
            ? $request->file('cin_face_photo')->store('documents/cin_face', 'public')
            : null;
        $cinBackPath  = $request->hasFile('cin_back_photo')
            ? $request->file('cin_back_photo')->store('documents/cin_back', 'public')
            : null;
        $patentePath  = $request->hasFile('patente_photo')
            ? $request->file('patente_photo')->store('documents/patente', 'public')
            : null;

        $user = User::create([
            'name'                   => $fullName !== '' ? $fullName : $request->name,
            'email'                  => $request->email,
            'role'                   => $role,
            'status'                 => $isShipperRole ? 'pending' : 'active',
            'phone'                  => $request->input('phone'),
            'city'                   => $request->input('ville'),
            'address'                => $request->input('adresse'),
            'vat_number'             => $request->input('matricule_fiscale'),
            'cin_document_path'      => $cinFacePath,
            'cin_back_document_path' => $cinBackPath,
            'patente_document_path'  => $patentePath,
            'notes'                  => collect([
                $request->filled('company') ? 'Societe: ' . trim((string) $request->input('company')) : null,
                $request->filled('localite') ? 'Localite: ' . trim((string) $request->input('localite')) : null,
            ])->filter()->implode("\n"),
            'access_scopes' => RoleCatalog::canUseAdminScopes($role) ? RoleCatalog::defaultScopesForRole($role) : [],
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        // Expéditeur en attente → page de confirmation (pas le dashboard)
        if ($isShipperRole) {
            return redirect()->route('shipper.pending');
        }

        return redirect(route('dashboard', absolute: false));
    }
}
