<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NoteVoice</title>
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            background:
                radial-gradient(
                    circle at var(--x, 50%) var(--y, 50%),
                    rgba(255,255,255,0.10),
                    rgba(2,6,23,0.96) 60%
                ),
                repeating-linear-gradient(
                    0deg,
                    rgba(255,255,255,0.05),
                    rgba(255,255,255,0.05) 1px,
                    transparent 1px,
                    transparent 26px
                ),
                repeating-linear-gradient(
                    90deg,
                    rgba(255,255,255,0.05),
                    rgba(255,255,255,0.05) 1px,
                    transparent 1px,
                    transparent 26px
                ),
                #020617;
        }

        .glass {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(8px) saturate(140%);
            -webkit-backdrop-filter: blur(22px) saturate(140%);
            border: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow:
                inset 0 1px 0 rgba(255,255,255,0.15),
                0 20px 40px rgba(0,0,0,0.35);
        }

        .glass-strong {
            background: rgba(255, 255, 255, 0.16);
        }

        .glow {
            box-shadow:
                inset 0 1px 0 rgba(255,255,255,0.18),
                0 0 40px rgba(255,255,255,0.18);
        }

        .glow-red {
            box-shadow:
                0 0 36px rgba(239,68,68,0.45);
        }

        .fade-in {
            animation: fadeIn 0.6s ease forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(6px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body class="min-h-screen text-gray-100 flex flex-col">

<!-- Header -->
<header class="sticky top-6 z-50 mx-6">
    <div class="glass glass-strong glow rounded-2xl px-6 py-4 fade-in">
        <div class="max-w-5xl flex justify-between">
            <div class="text-lg font-semibold tracking-wide">
                NoteVoice
            </div>
        </div>
    </div>
</header>

<!-- Main -->
<main class="flex-1 py-20">
    <div class="max-w-3xl mx-auto space-y-12 fade-in">

        <!-- Recorder -->
        <div class="glass glow rounded-2xl p-6 space-y-4">
            <h1 class="text-xl font-semibold tracking-wide">
                Record
            </h1>

            <p id="status" class="text-sm text-gray-300">
                Press record to start
            </p>

            <div class="flex gap-4">
                <button id="recordBtn"
                        class="px-5 py-2 rounded-lg bg-white/15 hover:bg-white/25 transition glow border border-white/30">
                    Record
                </button>

                <button id="stopBtn" disabled
                        class="px-5 py-2 rounded-lg bg-red-500/45 opacity-40 cursor-not-allowed transition border border-red-400/40">
                    Stop
                </button>
            </div>
        </div>

        <!-- History -->
        <div class="glass rounded-2xl p-6 space-y-6">
            <h2 class="text-lg font-semibold tracking-wide">
                Notes
            </h2>

            @forelse ($audios as $audio)
                <div class="glass rounded-xl p-4 space-y-3 fade-in">
                    <input
                        class="w-full bg-transparent border border-white/25 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-white/50"
                        value="{{ $audio->title }}"
                        placeholder="Title"
                        onchange="updateField({{ $audio->id }}, { title: this.value })"
                    >

                    <textarea
                        rows="2"
                        class="w-full bg-transparent border border-white/15 rounded-lg px-3 py-2 text-sm text-gray-300 focus:outline-none focus:border-white/40 resize-none"
                        placeholder="Description (optional)"
                        onchange="updateField({{ $audio->id }}, { description: this.value })"
                    >{{ $audio->description }}</textarea>

                    <audio controls class="w-full">
                        <source src="{{ asset('storage/' . $audio->path) }}">
                    </audio>

                    <div class="flex justify-between text-xs text-gray-400">
                        <span>{{ $audio->created_at->format('d M Y, H:i') }}</span>

                        <button
                            onclick="deleteAudio({{ $audio->id }})"
                            class="text-red-400 hover:text-red-300 transition">
                            Delete
                        </button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400">
                    No notes yet.
                </p>
            @endforelse
        </div>
    </div>
</main>

<!-- Footer -->
<footer class="mx-6 mb-6">
    <div class="glass rounded-2xl px-6 py-4 text-center text-xs text-gray-400">
        © {{ date('Y') }} NoteVoice · Clear thoughts, clearly stored
    </div>
</footer>

<script>
    // Mouse-following background light
    document.addEventListener('mousemove', e => {
        const x = (e.clientX / window.innerWidth) * 100;
        const y = (e.clientY / window.innerHeight) * 100;
        document.body.style.setProperty('--x', x + '%');
        document.body.style.setProperty('--y', y + '%');
    });

    let mediaRecorder;
    let audioChunks = [];

    const recordBtn = document.getElementById('recordBtn');
    const stopBtn = document.getElementById('stopBtn');
    const statusText = document.getElementById('status');

    recordBtn.onclick = async () => {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        mediaRecorder = new MediaRecorder(stream);
        audioChunks = [];

        mediaRecorder.ondataavailable = e => audioChunks.push(e.data);

        mediaRecorder.onstop = async () => {
            const blob = new Blob(audioChunks, { type: 'audio/webm' });
            const formData = new FormData();
            formData.append('audio', blob, 'recording.webm');

            await fetch('/upload-audio', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            });

            location.reload();
        };

        mediaRecorder.start();
        statusText.textContent = 'Recording…';

        recordBtn.disabled = true;
        stopBtn.disabled = false;

        recordBtn.classList.add('opacity-40', 'cursor-not-allowed');
        stopBtn.classList.remove('opacity-40', 'cursor-not-allowed');
        stopBtn.classList.add('glow-red');
    };

    stopBtn.onclick = () => {
        mediaRecorder.stop();
        statusText.textContent = 'Saving…';

        recordBtn.disabled = false;
        stopBtn.disabled = true;

        recordBtn.classList.remove('opacity-40', 'cursor-not-allowed');
        stopBtn.classList.add('opacity-40', 'cursor-not-allowed');
        stopBtn.classList.remove('glow-red');
    };

    function updateField(id, data) {
        fetch(`/audio/${id}`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(data)
        });
    }

    function deleteAudio(id) {
        if (!confirm('Delete this note?')) return;

        fetch(`/audio/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        }).then(() => location.reload());
    }
</script>

</body>
</html>
