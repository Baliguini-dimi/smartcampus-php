<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\Thread;
use App\Services\Schooling\MessagingService;
use Illuminate\Http\Request;

class ThreadController extends Controller
{
    public function __construct(private MessagingService $messaging) {}

    public function index(Request $request)
    {
        $userId = $request->user()->id;

        return view('communication.threads.index', [
            'threads' => Thread::with('members.user')->whereHas('members', fn ($member) => $member->where('user_id', $userId))
                ->orderByDesc('last_message_at')->orderByDesc('id')->paginate(20),
            'userId' => $userId,
        ]);
    }

    public function create(Request $request)
    {
        return view('communication.threads.create', [
            'recipients' => $this->messaging->recipientsFor($request->user())->orderBy('name')->get()
                ->mapWithKeys(fn ($user) => [$user->id => "{$user->name} ({$user->role->label()})"]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['recipient_id' => 'required|integer', 'subject' => 'required|string|max:150', 'body' => 'required|string|max:5000']);
        // Read through the allowed list: an account of another school is simply unknown.
        $recipient = $this->messaging->recipientsFor($request->user())->findOrFail($data['recipient_id']);
        $thread = $this->messaging->open($request->user(), $recipient, $data['subject'], $data['body']);

        return redirect()->route('threads.show', $thread)->with('success', 'Message envoyé.');
    }

    public function show(Request $request, Thread $thread)
    {
        $this->ensureMember($request, $thread);
        $this->messaging->markRead($thread, $request->user());

        return view('communication.threads.show', [
            'thread' => $thread->load('members.user'),
            'messages' => $thread->messages()->with('user')->orderByDesc('id')->paginate(30),
            'userId' => $request->user()->id,
        ]);
    }

    public function reply(Request $request, Thread $thread)
    {
        $this->ensureMember($request, $thread);
        $data = $request->validate(['body' => 'required|string|max:5000']);
        $this->messaging->reply($thread, $request->user(), $data['body']);

        return redirect()->route('threads.show', $thread)->with('success', 'Réponse envoyée.');
    }

    /** A thread one does not belong to does not exist, whatever the role. */
    private function ensureMember(Request $request, Thread $thread): void
    {
        abort_unless($thread->members()->where('user_id', $request->user()->id)->exists(), 404);
    }
}
