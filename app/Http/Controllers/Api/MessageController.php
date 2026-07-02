<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MessageController extends Controller
{
    /**
     * Liste des conversations de l'utilisateur connecté
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        // Récupère tous les messages où l'utilisateur est expéditeur ou destinataire
        $messages = Message::where('expediteur_id', $userId)
            ->orWhere('destinataire_id', $userId)
            ->with(['expediteur', 'destinataire'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Grouper par contact (conversation)
        $conversations = [];
        foreach ($messages as $message) {
            $contactId = $message->expediteur_id === $userId
                ? $message->destinataire_id
                : $message->expediteur_id;

            if (! isset($conversations[$contactId])) {
                $contact = $message->expediteur_id === $userId
                    ? $message->destinataire
                    : $message->expediteur;

                $conversations[$contactId] = [
                    'contact'        => $contact,
                    'dernier_message' => $message,
                    'non_lus'        => 0,
                ];
            }

            // Compter les messages non lus
            if ($message->destinataire_id === $userId && ! $message->lu) {
                $conversations[$contactId]['non_lus']++;
            }
        }

        return response()->json([
            'conversations' => array_values($conversations),
        ]);
    }

    /**
     * Historique des messages avec un contact
     */
    public function historique(Request $request, $contactId)
    {
        $userId = $request->user()->id;

        $messages = Message::where(function ($query) use ($userId, $contactId) {
            $query->where('expediteur_id', $userId)
                  ->where('destinataire_id', $contactId);
        })->orWhere(function ($query) use ($userId, $contactId) {
            $query->where('expediteur_id', $contactId)
                  ->where('destinataire_id', $userId);
        })
        ->with(['expediteur', 'destinataire'])
        ->orderBy('created_at', 'asc')
        ->get();

        // Marquer les messages reçus comme lus
        Message::where('expediteur_id', $contactId)
            ->where('destinataire_id', $userId)
            ->where('lu', false)
            ->update(['lu' => true]);

        return response()->json(['messages' => $messages]);
    }

    /**
     * Envoyer un message
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'destinataire_id' => 'required|exists:users,id',
            'contenu'         => 'required|string|max:2000',
            'piece_jointe'    => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Empêcher d'envoyer un message à soi-même
        if ($request->destinataire_id === $request->user()->id) {
            return response()->json([
                'message' => 'Vous ne pouvez pas vous envoyer un message à vous-même',
            ], 422);
        }

        $message = Message::create([
            'expediteur_id'   => $request->user()->id,
            'destinataire_id' => $request->destinataire_id,
            'contenu'         => $request->contenu,
            'piece_jointe'    => $request->piece_jointe,
            'lu'              => false,
        ]);

        return response()->json([
            'message' => 'Message envoyé',
            'data'    => $message->load('expediteur', 'destinataire'),
        ], 201);
    }

    /**
     * Marquer un message comme lu
     */
    public function marquerLu(Request $request, $id)
    {
        $message = Message::findOrFail($id);

        // Seul le destinataire peut marquer comme lu
        if ($message->destinataire_id !== $request->user()->id) {
            return response()->json(['message' => 'Action non autorisée'], 403);
        }

        $message->update(['lu' => true]);

        return response()->json([
            'message' => 'Message marqué comme lu',
            'data'    => $message,
        ]);
    }
}