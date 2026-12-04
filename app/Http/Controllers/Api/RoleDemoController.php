<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleDemoController extends Controller
{
    /**
     * Endpoint restricted to Administrator and Superadmin roles.
     */
    public function adminOnly(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Welcome to the Administrator portal.',
            'user' => [
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'role' => $request->user()->role->value,
            ],
            'authorized_roles' => ['Admin', 'superadmin'],
        ]);
    }

    /**
     * Endpoint restricted to Moderator roles.
     */
    public function moderatorOnly(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Welcome to the Moderator portal.',
            'user' => [
                'name' => $request->user()->name,
                'role' => $request->user()->role->value,
            ],
            'authorized_roles' => ['moderator', 'Admin', 'superadmin'],
        ]);
    }

    /**
     * Endpoint restricted to Community Champion roles.
     */
    public function communityChampionOnly(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Welcome to the Community Champion portal.',
            'user' => [
                'name' => $request->user()->name,
                'role' => $request->user()->role->value,
            ],
            'authorized_roles' => ['comunity-champion', 'Admin', 'superadmin'],
        ]);
    }

    /**
     * Endpoint restricted to M&E Officer roles.
     */
    public function meOfficerOnly(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Welcome to the M&E (Monitoring & Evaluation) Officer portal.',
            'user' => [
                'name' => $request->user()->name,
                'role' => $request->user()->role->value,
            ],
            'authorized_roles' => ['m&e officer', 'Admin', 'superadmin'],
        ]);
    }

    /**
     * Endpoint restricted to Sub-County DCS roles.
     */
    public function subCountyDcsOnly(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Welcome to the Sub-County DCS portal.',
            'user' => [
                'name' => $request->user()->name,
                'role' => $request->user()->role->value,
            ],
            'authorized_roles' => ['subcountydcs', 'Admin', 'superadmin'],
        ]);
    }

    /**
     * Endpoint restricted to OMDC roles.
     */
    public function omdcOnly(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Welcome to the OMDC portal.',
            'user' => [
                'name' => $request->user()->name,
                'role' => $request->user()->role->value,
            ],
            'authorized_roles' => ['omdc', 'Admin', 'superadmin'],
        ]);
    }
}
