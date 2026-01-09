<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Audio;
use Illuminate\Support\Facades\Storage;


class AudioController extends Controller
{
    public function index()
    {
        $audios = Audio::latest()->get();

        return view('record', compact('audios'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'audio' => 'required|file|mimes:webm,wav,mp3|max:10240',
        ]);

        $path = $request->file('audio')->store('audio', 'public');

        $audio = Audio::create([
            'title' => 'Untitled recording',
            'description' => null,
            'path' => $path,
        ]);


        return response()->json($audio);
    }

    public function update(Request $request, Audio $audio)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $audio->update($request->only('title', 'description'));

        return response()->json(['success' => true]);
    }


    public function destroy(Audio $audio)
    {
        Storage::disk('public')->delete($audio->path);
        $audio->delete();

        return response()->json(['success' => true]);
    }
}

