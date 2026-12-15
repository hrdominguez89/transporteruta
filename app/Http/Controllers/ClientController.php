<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Contacto;
use App\Models\Credit;
use App\Models\Debit;
use App\Models\Payments;
use App\Models\Receipt;
use App\Models\Config;
use App\Http\Services\PaymentNotificationsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function clients()
    {
        $clients = Client::all();
        $config = Config::first();
        return view('client.index', ['clients' => $clients,'config'=>$config]);
    }

    public function store(StoreClientRequest $request)
    {
        $newClient = new Client;
        $newClient->name = $request->name;
        $newClient->dni = $request->dni;
        $newClient->address = $request->address;
        $newClient->city = $request->city;
        $newClient->phone = $request->phone;
        $newClient->ivaType = $request->ivaType;
        $newClient->balance = 0;
        $newClient->observations = $request->observations;

        // NUEVO: guardar días de vencimiento (null o número)
        $newClient->paymentTermDays = $request->input('paymentTermDays');

        $newClient->save();
        return redirect(route('showClient', $newClient->id));
    }

    public function show($id)
    {
        $client = Client::find($id);
        return view('client.show', ['client' => $client]);
    }

    /**
     * Reporte de deudores
     * Versión LEGACY restaurada (usa balance y totalWithIva)
     * Dejamos abajo, comentada, la versión nueva "al vuelo" para reactivarla cuando queramos.
     */
    public function generateDebtorsPdf()
    {
        $clients = Client::where('balance', '>', 0.0)
            ->orderBy('balance', 'desc')
            ->get();

        $saldos = [];
        $creditos= [];
        $debitos= [];
        $recibos = [];
        foreach ($clients as $client) {
            $saldos[$client->id] = 0;
            foreach ($client->invoices as $invoice) {
                if ($invoice->paid == 'NO') {
                    $saldos[$client->id] += (float)($invoice->totalWithIva ?? 0);
                    $credits = Credit::where('invoiceId', $invoice->id)
                    ->where('clientId',$client->id)
                    ->with('invoice')->get();
                    $creditos = array_merge($creditos, $credits->toArray());
                    $debits = Debit::where('invoiceId', $invoice->id)
                    ->where('clientId',$client->id)
                    ->with('invoice')->get();
                    $debitos = array_merge($debitos, $debits->toArray());
                    $receipts = $invoice->misrecibos;
                    foreach ($receipts as $receipt) {
                        $receiptArray = $receipt->toArray();
                        $receiptArray['invoice'] = ['number' => $invoice->number];
                        $recibos[] = $receiptArray;
                    }
                }
            }
        }
        $total = Client::all()->sum('balance');
        $date = now();
        $pdf = Pdf::loadView('client.report', [
            'clients' => $clients, 
            'total'   => $total, 
            'date'    => $date,
            'saldos'  => $saldos,
            'creditos'=>$creditos,
            'debitos' =>$debitos,
            'recibos' => $recibos

        ]);
        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream('Reporte-cuenta-corriente-general.pdf');
    }

    public function update(UpdateClientRequest $request, $id)
    {
        $client = Client::find($id);
        $client->name = $request->name;
        $client->dni = $request->dni;
        $client->address = $request->address;
        $client->city = $request->city;
        $client->phone = $request->phone;
        $client->ivaType = $request->ivaType;
        $client->observations = $request->observations;
        $client->paymentTermDays = (int)$request->paymentsDay;
        $client->save();
        return redirect(route('showClient', $client->id));
    }
    public function generateContact(Request $request, $id)
    {
        $contacto = new Contacto();
        $contacto->client_id = $id;
        $contacto->nombre = $request->name ?? "-";
        $contacto->apellido = $request->lastname ?? "-";
        $contacto->telefono = $request->telefono ?? "-";
        $contacto->mail = $request->mail ?? "-";
        $contacto->comentario = $request->comentarios ?? "-";
        $contacto->save();

        foreach ($request->category ?? [] as $categoria) {
            $contacto->categorias()->create(['categoria' => $categoria]);
        }

        return redirect(route('showClient', $id));
    }
    public function editContact(Request $request, $id_contacto, $id_cliente)
    {
        $contacto = Contacto::findOrFail($id_contacto);
        $contacto->nombre = $request->name ?? "-";
        $contacto->apellido = $request->lastname ?? "-";
        $contacto->telefono = $request->telefono ?? "-";
        $contacto->mail = $request->mail ?? "-";
        $contacto->comentario = $request->comentarios ?? "-";
        $contacto->save();

        $contacto->categorias()->delete();
        foreach ($request->category ?? [] as $categoria) {
            $contacto->categorias()->create(['categoria' => $categoria]);
        }

        return redirect(route('showClient', $id_cliente));
    }
    public function deleteContacto(Request $request,$id_contacto,$id_cliente)
    {
        Contacto::findOrFail($id_contacto)->delete();
        return redirect(route('showClient', $id_cliente));
    }
    public function updateConfig(Request $request)
    {
        $data = $request->validate([
            'dia'  => 'required|integer|between:0,6',
            'hora' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
        ]);

        $data['automatico'] = $request->boolean('automatico');
        Config::updateOrCreate(['id' => 1], $data);
        return redirect(route('clients'));
    }
    public function idsANotificar(PaymentNotificationsService $service)
    {
        return response()->json($service->idsANotificar());
    }
    public function notificarCliente($id, PaymentNotificationsService $service)
    {
        set_time_limit(0);

        return response()->json(['enviado' => $service->enviarPorCliente($id)]);
    }
}