<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NoteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Auth::user()->notes();

        if ($request->filled('q')) {
            $query->where('title', 'like', '%' . $request->q . '%');
        }


        $notes = $query->orderBy('is_pinned', 'desc')
            ->orderBy('updated_at', 'desc')
            ->paginate(20);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'data' => $notes->items(),
                'links_html' => $notes->links('pagination::tailwind')->render(),
                'current_page' => $notes->currentPage(),
                'last_page' => $notes->lastPage(),
                'total' => $notes->total()
            ]);
        }


        return view('notes.index', compact('notes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('notes.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|max:255',
            'content' => 'nullable|string',
            'color' => ['nullable', 'regex:/^#([A-Fa-f0-9]{6})$/']
        ]);

        $validated['color'] = $validated['color'] ?? '#6366f1';

        Auth::user()->notes()->create($validated);

        return redirect()->route('notes.index')->with('success', 'Заметка успешно создана!');
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Note $note)
    {
        if ($note->user_id !== Auth::id()) {
            abort(403);
        }
        return view('notes.edit', compact('note'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Note $note)
    {
        if ($note->user_id !== Auth::id()) abort(403);

        $validated = $request->validate([
            'title' => 'required|max:255',
            'content' => 'nullable|string',
            'color' => ['nullable', 'regex:/^#([A-Fa-f0-9]{6})$/']
        ]);

        $validated['color'] = $validated['color'] ?? '#6366f1';

        $note->update($validated);

        return redirect()->route('notes.index')->with('success', 'Заметка обновлена!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Note $note)
    {
        if ($note->user_id !== Auth::id()) abort(403);

        $note->delete();

        return redirect()->route('notes.index')->with('success', 'Заметка удалена.');
    }

    public function togglePin(Note $note)
    {
        if ($note->user_id !== Auth::id()) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $note->is_pinned = !$note->is_pinned;
        $note->save();

        return response()->json([
            'success' => true,
            'is_pinned' => $note->is_pinned
        ]);
    }
}
