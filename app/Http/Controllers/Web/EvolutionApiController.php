<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class EvolutionApiController extends Controller
{
    public function update(Request $request)
    {
        $request->validate([
            'evolution_api_url' => 'nullable|url',
            'evolution_api_key' => 'nullable|string',
            'evolution_instance' => 'nullable|string',
        ]);

        $tenant = Auth::user()->tenant;
        
        // Remove trailling slash from url
        $url = $request->evolution_api_url ? rtrim($request->evolution_api_url, '/') : null;

        $tenant->update([
            'evolution_api_url' => $url,
            'evolution_api_key' => $request->evolution_api_key,
            'evolution_instance' => $request->evolution_instance,
        ]);

        return back()->with('success', 'Configurações da Evolution API salvas com sucesso.')->with('tab', 'integracoes');
    }

    public function testConnection(Request $request)
    {
        $url = $request->input('evolution_api_url');
        $apiKey = $request->input('evolution_api_key');

        if (!$url) {
            return response()->json(['success' => false, 'message' => 'A URL da API não foi fornecida.']);
        }

        $url = rtrim($url, '/');

        try {
            $response = Http::withHeaders([
                'apikey' => $apiKey,
                'Authorization' => 'Bearer ' . $apiKey
            ])->timeout(10)->get($url);

            if ($response->successful()) {
                $data = $response->json();
                
                // Usually returns status 200 and version info
                if (isset($data['status']) && $data['status'] === 200) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Conexão bem-sucedida!',
                        'version' => $data['version'] ?? 'Desconhecida',
                        'data' => $data
                    ]);
                }

                return response()->json([
                    'success' => true, 
                    'message' => 'A API respondeu, mas o formato foi inesperado.',
                    'data' => $data
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Falha na conexão: ' . $response->status() . ' - ' . $response->body()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao conectar: ' . $e->getMessage()
            ]);
        }
    }
}
