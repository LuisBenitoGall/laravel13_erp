<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateUserEmail;
use App\Domains\Admin\Actions\CreateUserPhone;
use App\Domains\Admin\Actions\DeleteUserEmail;
use App\Domains\Admin\Actions\DeleteUserPhone;
use App\Domains\Admin\Actions\MarkUserPhonePrimary;
use App\Domains\Admin\Actions\UpdateUserPhone;
use App\Domains\Admin\Http\Requests\StoreCommercialLinkUserEmailRequest;
use App\Domains\Admin\Http\Requests\StoreCommercialLinkUserPhoneRequest;
use App\Domains\Admin\Http\Requests\UpdateCommercialLinkUserPhoneRequest;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Http\Controllers\Controller;
use App\Models\Phone;
use App\Models\UserEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Show + nested emails/phones del contacto CP (R-TEN-10).
 * Authz: circuito.update + contraparte tutelada por sesión (≠ company-users).
 */
class CommercialLinkUserContactController extends Controller
{
    public function showForCustomer(CustomerProvider $customerProvider, int $user): JsonResponse
    {
        return $this->show(CommercialLinkCounterpart::forCustomer($customerProvider), $user);
    }

    public function showForProvider(int $provider, int $user): JsonResponse
    {
        return $this->show(CommercialLinkCounterpart::forProvider($provider), $user);
    }

    public function storeEmailForCustomer(
        StoreCommercialLinkUserEmailRequest $request,
        CustomerProvider $customerProvider,
        int $user,
        CreateUserEmail $action,
    ): RedirectResponse {
        return $this->storeEmail($request, CommercialLinkCounterpart::forCustomer($customerProvider), $user, $action);
    }

    public function storeEmailForProvider(
        StoreCommercialLinkUserEmailRequest $request,
        int $provider,
        int $user,
        CreateUserEmail $action,
    ): RedirectResponse {
        return $this->storeEmail($request, CommercialLinkCounterpart::forProvider($provider), $user, $action);
    }

    public function destroyEmailForCustomer(
        CustomerProvider $customerProvider,
        int $user,
        int $userEmail,
        DeleteUserEmail $action,
    ): RedirectResponse {
        return $this->destroyEmail(
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $user,
            $userEmail,
            $action,
        );
    }

    public function destroyEmailForProvider(
        int $provider,
        int $user,
        int $userEmail,
        DeleteUserEmail $action,
    ): RedirectResponse {
        return $this->destroyEmail(
            CommercialLinkCounterpart::forProvider($provider),
            $user,
            $userEmail,
            $action,
        );
    }

    public function storePhoneForCustomer(
        StoreCommercialLinkUserPhoneRequest $request,
        CustomerProvider $customerProvider,
        int $user,
        CreateUserPhone $action,
    ): RedirectResponse {
        return $this->storePhone($request, CommercialLinkCounterpart::forCustomer($customerProvider), $user, $action);
    }

    public function storePhoneForProvider(
        StoreCommercialLinkUserPhoneRequest $request,
        int $provider,
        int $user,
        CreateUserPhone $action,
    ): RedirectResponse {
        return $this->storePhone($request, CommercialLinkCounterpart::forProvider($provider), $user, $action);
    }

    public function updatePhoneForCustomer(
        UpdateCommercialLinkUserPhoneRequest $request,
        CustomerProvider $customerProvider,
        int $user,
        int $phone,
        UpdateUserPhone $action,
    ): RedirectResponse {
        return $this->updatePhone(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $user,
            $phone,
            $action,
        );
    }

    public function updatePhoneForProvider(
        UpdateCommercialLinkUserPhoneRequest $request,
        int $provider,
        int $user,
        int $phone,
        UpdateUserPhone $action,
    ): RedirectResponse {
        return $this->updatePhone(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $user,
            $phone,
            $action,
        );
    }

    public function destroyPhoneForCustomer(
        CustomerProvider $customerProvider,
        int $user,
        int $phone,
        DeleteUserPhone $action,
    ): RedirectResponse {
        return $this->destroyPhone(
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $user,
            $phone,
            $action,
        );
    }

    public function destroyPhoneForProvider(
        int $provider,
        int $user,
        int $phone,
        DeleteUserPhone $action,
    ): RedirectResponse {
        return $this->destroyPhone(
            CommercialLinkCounterpart::forProvider($provider),
            $user,
            $phone,
            $action,
        );
    }

    public function markPrimaryPhoneForCustomer(
        CustomerProvider $customerProvider,
        int $user,
        int $phone,
        MarkUserPhonePrimary $action,
    ): RedirectResponse {
        return $this->markPrimaryPhone(
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $user,
            $phone,
            $action,
        );
    }

    public function markPrimaryPhoneForProvider(
        int $provider,
        int $user,
        int $phone,
        MarkUserPhonePrimary $action,
    ): RedirectResponse {
        return $this->markPrimaryPhone(
            CommercialLinkCounterpart::forProvider($provider),
            $user,
            $phone,
            $action,
        );
    }

    private function show(CommercialLinkCounterpart $counterpart, int $userId): JsonResponse
    {
        abort_unless($counterpart->allowsManageUsers(request()->user()), 403);

        $contact = $counterpart->findUser($userId)->load(['emails', 'phones']);
        $position = $counterpart->company->users()
            ->whereKey($contact->id)
            ->first()
            ?->getRelationValue('pivot')
            ?->getAttribute('position');

        return response()->json([
            'id' => $contact->id,
            'name' => $contact->name,
            'surname' => $contact->surname,
            'email' => $contact->email,
            'position' => is_string($position) ? $position : null,
            'emails' => $contact->emails
                ->sortBy('id')
                ->values()
                ->map(fn (UserEmail $email): array => [
                    'id' => $email->id,
                    'email' => $email->email,
                    'description' => $email->description,
                ])
                ->all(),
            'phones' => $contact->phones
                ->sortBy(fn (Phone $phone): string => sprintf(
                    '%d-%010d',
                    $phone->is_primary ? 0 : 1,
                    $phone->id,
                ))
                ->values()
                ->map(fn (Phone $phone): array => [
                    'id' => $phone->id,
                    'e164' => $phone->e164,
                    'ext' => $phone->ext,
                    'type' => (string) $phone->getRawOriginal('type'),
                    'label' => $phone->label,
                    'notes' => $phone->notes,
                    'is_primary' => (bool) $phone->is_primary,
                    'is_whatsapp' => (bool) $phone->is_whatsapp,
                    'is_verified' => (bool) $phone->is_verified,
                ])
                ->all(),
        ]);
    }

    private function storeEmail(
        StoreCommercialLinkUserEmailRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $userId,
        CreateUserEmail $action,
    ): RedirectResponse {
        $action->handle($counterpart->findUser($userId), $request->validated(), $counterpart->company);

        return back()->with('success', __('email_adicional_creado'));
    }

    private function destroyEmail(
        CommercialLinkCounterpart $counterpart,
        int $userId,
        int $userEmailId,
        DeleteUserEmail $action,
    ): RedirectResponse {
        abort_unless($counterpart->allowsManageUsers(request()->user()), 403);

        $contact = $counterpart->findUser($userId);
        $email = UserEmail::query()
            ->where('user_id', $contact->id)
            ->whereKey($userEmailId)
            ->firstOrFail();

        $action->handle($email, $counterpart->company);

        return back()->with('success', __('email_adicional_eliminado'));
    }

    private function storePhone(
        StoreCommercialLinkUserPhoneRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $userId,
        CreateUserPhone $action,
    ): RedirectResponse {
        $action->handle($counterpart->findUser($userId), $request->validated(), $counterpart->company);

        return back()->with('success', __('telefono_creado'));
    }

    private function updatePhone(
        UpdateCommercialLinkUserPhoneRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $userId,
        int $phoneId,
        UpdateUserPhone $action,
    ): RedirectResponse {
        $phone = $this->findContactPhone($counterpart, $userId, $phoneId);
        $action->handle($phone, $request->validated(), $counterpart->company);

        return back()->with('success', __('telefono_actualizado'));
    }

    private function destroyPhone(
        CommercialLinkCounterpart $counterpart,
        int $userId,
        int $phoneId,
        DeleteUserPhone $action,
    ): RedirectResponse {
        abort_unless($counterpart->allowsManageUsers(request()->user()), 403);

        $phone = $this->findContactPhone($counterpart, $userId, $phoneId);
        $action->handle($phone, $counterpart->company);

        return back()->with('success', __('telefono_eliminado'));
    }

    private function markPrimaryPhone(
        CommercialLinkCounterpart $counterpart,
        int $userId,
        int $phoneId,
        MarkUserPhonePrimary $action,
    ): RedirectResponse {
        abort_unless($counterpart->allowsManageUsers(request()->user()), 403);

        $phone = $this->findContactPhone($counterpart, $userId, $phoneId);
        $action->handle($phone, $counterpart->company);

        return back()->with('success', __('telefono_marcado_primario'));
    }

    private function findContactPhone(
        CommercialLinkCounterpart $counterpart,
        int $userId,
        int $phoneId,
    ): Phone {
        $contact = $counterpart->findUser($userId);

        /** @var Phone $phone */
        $phone = Phone::query()
            ->where('phoneable_type', $contact->getMorphClass())
            ->where('phoneable_id', $contact->id)
            ->whereKey($phoneId)
            ->firstOrFail();

        return $phone;
    }
}
