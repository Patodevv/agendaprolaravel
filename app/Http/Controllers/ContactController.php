<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ContactController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // 1. Pegamos o termo de busca (se houver)
        $searchTerm = $request->input('search');

        // 2. Iniciamos a consulta vinculada ao usuário logado
        $contactsQuery = auth()->user()->contacts();

        // 3. Se houver busca, aplicamos os filtros (usando o WHERE do SQL)
        if ($searchTerm) {
            $contactsQuery->where(function ($matchingContactsQuery) use ($searchTerm) {
                $matchingContactsQuery->where('name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('email', 'LIKE', "%{$searchTerm}%");
            });
        }

        // 4. Pegamos os resultados ordenados pelo mais recente
        $contacts = $contactsQuery->latest()->get();

        return view('contatos.index', [
            'contacts' => $contacts,
            'search' => $searchTerm,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('contatos.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedContactData = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email',
            'type' => 'required',
            'notes' => 'nullable|string',
            'photo' => 'nullable|image|max:2048', // Máximo 2MB
        ]);

        if ($request->hasFile('photo')) {
            // Salva a imagem na pasta 'contacts' dentro de 'public'
            $validatedContactData['photo'] = $request->file('photo')->store('contacts', 'public');
        }

        // Cria o contato vinculado ao usuário logado usando os dados validados
        Auth::user()->contacts()->create($validatedContactData);

        // Chave 'success' (Verde)
        return redirect()->route('contacts.index')->with('success', 'Contato adicionado com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Contact $contact)
    {
        // Segurança: Verifica se o contato pertence ao usuário
        if ($contact->user_id !== auth()->id()) {
            abort(403, 'Acesso negado.');
        }

        return view('contatos.edit', compact('contact'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Contact $contact)
    {
        // Segurança: Verifica se o contato pertence ao usuário
        if ($contact->user_id !== auth()->id()) {
            abort(403);
        }

        $validatedContactData = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email',
            'type' => 'required|in:Pessoal,Trabalho,Outros',
            'notes' => 'nullable|string',
            'photo' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            // Apaga a foto antiga se existir
            if ($contact->photo) {
                Storage::disk('public')->delete($contact->photo);
            }
            // Salva a nova
            $validatedContactData['photo'] = $request->file('photo')->store('contacts', 'public');
        }

        $contact->update($validatedContactData);

        // Chave 'update' (Amarelo)
        return redirect()->route('contacts.index')->with('update', 'Contato atualizado com sucesso!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Contact $contact)
    {
        // Segurança: Verifica se o contato pertence ao usuário
        if ($contact->user_id !== auth()->id()) {
            abort(403);
        }

        // Opcional recomendado: apaga a foto do storage ao deletar o contato
        if ($contact->photo) {
            Storage::disk('public')->delete($contact->photo);
        }

        $contact->delete();

        // Chave 'delete' (Vermelho)
        return redirect()->route('contacts.index')->with('delete', 'Contato removido com sucesso!');
    }

    public function exportPdf()
    {
        // Desativa o JIT do PCRE em tempo de execução para evitar estouro de memória no DomPDF
        ini_set('pcre.jit', '0');

        $contacts = auth()->user()->contacts()->latest()->get();

        // Carrega a view específica para o PDF e passa os contatos
        $agendaPdf = Pdf::loadView('contatos.pdf', compact('contacts'));

        // Faz o download do arquivo com o nome 'minha_agenda.pdf'
        return $agendaPdf->download('minha_agenda.pdf');
    }
}
