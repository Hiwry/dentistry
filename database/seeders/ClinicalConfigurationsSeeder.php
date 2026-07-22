<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\ConfiguracaoDoenca;
use App\Models\ConfiguracaoMedicamento;
use App\Models\ConfiguracaoCondicao;
use App\Models\ConfiguracaoExame;
use App\Models\ConfiguracaoProcedimento;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClinicalConfigurationsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Obter todos os tenants ou criar um padrão se não houver nenhum
        $tenants = Tenant::all();
        if ($tenants->isEmpty()) {
            $tenant = Tenant::create([
                'nome' => 'Clínica Principal',
                'slug' => 'clinica-principal',
                'email' => 'contato@clinica.com',
                'telefone' => '(11) 99999-9999',
                'cor_primaria' => '#14b8a6',
                'cor_secundaria' => '#ffffff',
                'ativo' => true,
            ]);
            $tenants = collect([$tenant]);
        }

        foreach ($tenants as $tenant) {
            $this->seedDiseasesAndMedicines($tenant->id);
            $this->seedExams($tenant->id);
            $this->seedOdontogramConditions($tenant->id);
            $this->seedProcedures($tenant->id);
        }
    }

    private function seedDiseasesAndMedicines(int $tenantId): void
    {
        // 1. Doenças
        $doencas = [
            [
                'nome' => 'Diabetes Mellitus',
                'descricao' => 'Distúrbio metabólico caracterizado por hiperglicemia persistente.',
                'cuidados_odontologicos' => 'Profilaxia antibiótica para cirurgias se descontrolada; evitar estresse; agendar consultas pela manhã; monitorar glicemia e atentar para cicatrização lenta.',
                'contraindicacoes' => 'Evitar cirurgias se glicemia de jejum > 200 mg/dL sem liberação prévia do endocrinologista.',
                'alerta_clinico_grau' => 'alto'
            ],
            [
                'nome' => 'Hipertensão Arterial',
                'descricao' => 'Condição clínica multifatorial caracterizada por níveis elevados de pressão arterial.',
                'cuidados_odontologicos' => 'Medir pressão antes do atendimento; limitar uso de anestésico com vasoconstritor adrenérgico a no máximo 2 tubetes (1:100.000); controle de ansiedade.',
                'contraindicacoes' => 'Evitar vasoconstritores em concentrações elevadas se pressão > 160/100 mmHg; adiar tratamento eletivo se PA > 180/110 mmHg.',
                'alerta_clinico_grau' => 'medio'
            ],
            [
                'nome' => 'Hemofilia / Coagulopatia',
                'descricao' => 'Distúrbios de coagulação sanguínea hereditários.',
                'cuidados_odontologicos' => 'Exames de coagulação prévios (TAP/KPTT); hemostasia local rigorosa; evitar raspagens profundas ou cirurgias sem liberação escrita do hematologista.',
                'contraindicacoes' => 'Procedimentos invasivos sem reposição de fator de coagulação prévio são estritamente proibidos.',
                'alerta_clinico_grau' => 'critico'
            ],
            [
                'nome' => 'Alergia a Penicilinas',
                'descricao' => 'Hipersensibilidade a antibióticos do grupo das penicilinas.',
                'cuidados_odontologicos' => 'Substituir por macrolídeos (Clindamicina ou Azitromicina) quando indicada profilaxia ou terapia antibiótica.',
                'contraindicacoes' => 'Amoxicilina, Ampicilina, Benzetacil, Cefalexina (alergia cruzada moderada) e derivados de penicilina.',
                'alerta_clinico_grau' => 'alto'
            ],
            [
                'nome' => 'Asma Brônquica',
                'descricao' => 'Doença inflamatória crônica das vias aéreas.',
                'cuidados_odontologicos' => 'Paciente deve trazer inalador de resgate; evitar estresse emocional; consultas rápidas.',
                'contraindicacoes' => 'Evitar o uso de Ácido Acetilsalicílico (AAS) e anti-inflamatórios não esteroidais (AINEs) que possam induzir broncoespasmo.',
                'alerta_clinico_grau' => 'medio'
            ],
            [
                'nome' => 'Cardiopatia Grave (Pós-Infarto / Valvular)',
                'descricao' => 'Histórico de doenças cardiovasculares graves, incluindo infarto prévio ou próteses valvares.',
                'cuidados_odontologicos' => 'Profilaxia antibiótica recomendada para prevenção de Endocardite Infecciosa em procedimentos invasivos; limitar vasoconstritores.',
                'contraindicacoes' => 'Anestésicos com vasoconstritores adrenérgicos em pacientes com arritmias graves ou infarto recente (< 6 meses).',
                'alerta_clinico_grau' => 'alto'
            ]
        ];

        $doencasCriadas = [];
        foreach ($doencas as $doencaData) {
            $doencaData['tenant_id'] = $tenantId;
            $doencasCriadas[$doencaData['nome']] = ConfiguracaoDoenca::firstOrCreate(
                ['tenant_id' => $tenantId, 'nome' => $doencaData['nome']],
                $doencaData
            );
        }

        // 2. Medicamentos
        $medicamentos = [
            ['nome' => 'Metformina 850mg', 'principio_ativo' => 'Cloridrato de metformina'],
            ['nome' => 'Anlodipino 5mg', 'principio_ativo' => 'Besilato de anlodipino'],
            ['nome' => 'Atenolol 50mg', 'principio_ativo' => 'Atenolol'],
            ['nome' => 'Amoxicilina 500mg', 'principio_ativo' => 'Amoxicilina tri-hidratada'],
            ['nome' => 'Clindamicina 300mg', 'principio_ativo' => 'Cloridrato de clindamicina'],
            ['nome' => 'Dipirona Sódica 500mg', 'principio_ativo' => 'Dipirona monoidratada'],
            ['nome' => 'Paracetamol 750mg', 'principio_ativo' => 'Paracetamol'],
            ['nome' => 'Ibuprofeno 600mg', 'principio_ativo' => 'Ibuprofeno'],
            ['nome' => 'Nimesulida 100mg', 'principio_ativo' => 'Nimesulida']
        ];

        $medsCriados = [];
        foreach ($medicamentos as $medData) {
            $medData['tenant_id'] = $tenantId;
            $medsCriados[$medData['nome']] = ConfiguracaoMedicamento::firstOrCreate(
                ['tenant_id' => $tenantId, 'nome' => $medData['nome']],
                $medData
            );
        }

        // 3. Relação Doença x Medicamentos Sugeridos (Tabela pivô)
        $relacoes = [
            'Diabetes Mellitus' => ['Metformina 850mg'],
            'Hipertensão Arterial' => ['Anlodipino 5mg', 'Atenolol 50mg'],
            'Cardiopatia Grave (Pós-Infarto / Valvular)' => ['Anlodipino 5mg', 'Atenolol 50mg']
        ];

        foreach ($relacoes as $nomeDoenca => $nomesMeds) {
            if (isset($doencasCriadas[$nomeDoenca])) {
                $doenca = $doencasCriadas[$nomeDoenca];
                $syncIds = [];
                foreach ($nomesMeds as $nomeMed) {
                    if (isset($medsCriados[$nomeMed])) {
                        $syncIds[] = $medsCriados[$nomeMed]->id;
                    }
                }
                $doenca->medicamentosSugeridos()->sync($syncIds);
            }
        }
    }

    private function seedExams(int $tenantId): void
    {
        $exames = [
            ['nome' => 'Radiografia Periapical', 'descricao' => 'Exame radiográfico intraoral detalhado de um dente específico e sua região periapical.'],
            ['nome' => 'Radiografia Panorâmica', 'descricao' => 'Exame radiográfico extraoral que oferece visão geral das arcadas, ossos maxilares e articulações.'],
            ['nome' => 'Tomografia Computadorizada Cone Beam', 'descricao' => 'Exame tridimensional de alta resolução espacial para avaliação óssea e canais.'],
            ['nome' => 'Biópsia Odontológica', 'descricao' => 'Remoção de tecido vivo para análise anatomopatológica laboratorial.'],
            ['nome' => 'Fotografia Intraoral', 'descricao' => 'Registro fotográfico clínico das faces dentárias e tecidos moles para acompanhamento.'],
            ['nome' => 'Exame Clínico Odontológico', 'descricao' => 'Avaliação clínica visual, palpação e percussão realizada pelo profissional.'],
            ['nome' => 'Escaneamento Intraoral', 'descricao' => 'Mapeamento digital 3D da arcada dentária para modelos de estudo.'],
        ];

        foreach ($exames as $exameData) {
            $exameData['tenant_id'] = $tenantId;
            ConfiguracaoExame::firstOrCreate(
                ['tenant_id' => $tenantId, 'nome' => $exameData['nome']],
                $exameData
            );
        }
    }

    private function seedOdontogramConditions(int $tenantId): void
    {
        $condicoes = [
            ['nome' => 'Cárie Mesial', 'codigo' => 'carie_mesial', 'cor_legenda' => '#EF4444', 'icone_legenda' => 'carie'],
            ['nome' => 'Cárie Distal', 'codigo' => 'carie_distal', 'cor_legenda' => '#EF4444', 'icone_legenda' => 'carie'],
            ['nome' => 'Cárie Oclusal', 'codigo' => 'carie_oclusal', 'cor_legenda' => '#EF4444', 'icone_legenda' => 'carie'],
            ['nome' => 'Cárie Cervical', 'codigo' => 'carie_cervical', 'cor_legenda' => '#EF4444', 'icone_legenda' => 'carie'],
            ['nome' => 'Lesão Periapical', 'codigo' => 'lesao_periapical', 'cor_legenda' => '#DC2626', 'icone_legenda' => 'lesao'],
            ['nome' => 'Dente Ausente', 'codigo' => 'ausente', 'cor_legenda' => '#64748B', 'icone_legenda' => 'ausente'],
            ['nome' => 'Dente Incluso', 'codigo' => 'incluso', 'cor_legenda' => '#EAB308', 'icone_legenda' => 'incluso'],
            ['nome' => 'Dente Ectópico', 'codigo' => 'ectopico', 'cor_legenda' => '#F59E0B', 'icone_legenda' => 'ectopico'],
            ['nome' => 'Tártaro / Cálculo', 'codigo' => 'tartaro', 'cor_legenda' => '#10B981', 'icone_legenda' => 'tartaro'],
            ['nome' => 'Restaurado', 'codigo' => 'restaurado', 'cor_legenda' => '#3B82F6', 'icone_legenda' => 'restaurado'],
            ['nome' => 'Escurecido', 'codigo' => 'escurecido', 'cor_legenda' => '#4B5563', 'icone_legenda' => 'escurecido'],
        ];

        foreach ($condicoes as $condicaoData) {
            $condicaoData['tenant_id'] = $tenantId;
            ConfiguracaoCondicao::firstOrCreate(
                ['tenant_id' => $tenantId, 'codigo' => $condicaoData['codigo']],
                $condicaoData
            );
        }
    }

    private function seedProcedures(int $tenantId): void
    {
        $procedimentos = [
            ['nome' => 'Consulta Inicial / Avaliação Diagnóstica', 'codigo_tuss' => '81000065', 'valor_sugerido' => 120.00],
            ['nome' => 'Restauração de Resina Fotopolimerizável (1 Face)', 'codigo_tuss' => '82000875', 'valor_sugerido' => 180.00],
            ['nome' => 'Restauração de Resina Fotopolimerizável (Multi-faces)', 'codigo_tuss' => '82000891', 'valor_sugerido' => 250.00],
            ['nome' => 'Profilaxia com Jato de Bicarbonato / Raspagem', 'codigo_tuss' => '82001553', 'valor_sugerido' => 150.00],
            ['nome' => 'Tratamento Endodôntico (Canal) em Dente Anterior', 'codigo_tuss' => '82001600', 'valor_sugerido' => 600.00],
            ['nome' => 'Tratamento Endodôntico (Canal) em Molar', 'codigo_tuss' => '82001618', 'valor_sugerido' => 950.00],
            ['nome' => 'Extração de Dente Permanente (Exodontia)', 'codigo_tuss' => '82001391', 'valor_sugerido' => 300.00],
            ['nome' => 'Extração de Dente Semi-incluso / Incluso (Siso)', 'codigo_tuss' => '82001405', 'valor_sugerido' => 650.00],
            ['nome' => 'Clareamento Dental Caseiro (Par de Moldeiras + Gel)', 'codigo_tuss' => '82000212', 'valor_sugerido' => 500.00],
            ['nome' => 'Manutenção Mensal de Aparelho Ortodôntico', 'codigo_tuss' => '83000100', 'valor_sugerido' => 150.00],
        ];

        foreach ($procedimentos as $procData) {
            $procData['tenant_id'] = $tenantId;
            ConfiguracaoProcedimento::firstOrCreate(
                ['tenant_id' => $tenantId, 'nome' => $procData['nome']],
                $procData
            );
        }
    }
}
