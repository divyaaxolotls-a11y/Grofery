<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TargetGift;
use App\Types\Api\ApiResponseType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\View\View;

class TargetGiftController extends Controller
{
    public function index(): View
    {
        $page_title = "Target Gifts";
        return view('admin.target_gifts.index', compact('page_title'));
    }

    public function create(): View
    {
        $page_title = "Add Target Gift";
        return view('admin.target_gifts.form', compact('page_title'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'target_amount' => 'required|numeric|min:1',
            'gift_name' => 'required|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        TargetGift::create($request->all());
        return redirect()->route('admin.target-gifts.index')->with('success', 'Target Gift added successfully!');
    }

    public function edit($id): View
    {
        $gift = TargetGift::findOrFail($id);
        $page_title = "Edit Target Gift";
        return view('admin.target_gifts.form', compact('gift', 'page_title'));
    }

    public function update(Request $request, $id)
    {
        $gift = TargetGift::findOrFail($id);
        $request->validate([
            'target_amount' => 'required|numeric|min:1',
            'gift_name' => 'required|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $gift->update($request->all());
        return redirect()->route('admin.target-gifts.index')->with('success', 'Target Gift updated!');
    }

    public function destroy($id): JsonResponse
    {
        TargetGift::findOrFail($id)->delete();
        return ApiResponseType::sendJsonResponse(true, 'Deleted successfully', []);
    }

    public function getGifts(Request $request): JsonResponse
    {
        $query = TargetGift::query();
        $gifts = $query->orderBy('target_amount', 'asc')->get();

        return response()->json([
            'draw' => intval($request->draw),
            'recordsTotal' => TargetGift::count(),
            'data' => $gifts->map(function ($row) {
                return [
                    'id' => $row->id,
                    'target_amount' => '₹' . number_format($row->target_amount, 2),
                    'gift_name' => $row->gift_name,
                    'status' => '<span class="badge bg-' . ($row->status == 'active' ? 'green' : 'red') . '-lt">' . $row->status . '</span>',
                    'action' => '<a href="' . route('admin.target-gifts.edit', $row->id) . '" class="btn btn-sm btn-primary">Edit</a>
                                 <button class="btn btn-sm btn-danger delete-btn" data-id="' . $row->id . '">Delete</button>'
                ];
            }),
        ]);
    }
}