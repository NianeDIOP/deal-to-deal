<?php

namespace App\Http\Controllers;

use App\Support\LocalMailbox;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Boîte aux lettres de développement : voir les e-mails sans les envoyer. */
class LocalMailboxController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(LocalMailbox::allows($request), 404);

        return view('dev.mailbox', ['emails' => LocalMailbox::all()]);
    }

    public function show(Request $request, string $id): Response
    {
        abort_unless(LocalMailbox::allows($request), 404);
        $email = LocalMailbox::find($id);
        abort_unless($email, 404);

        return response($email['html']);
    }
}
