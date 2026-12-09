<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Language strings for the Dixeo plugin.
 *
 * @package    local_dixeo
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @author     Pierre FACQ <pierre.facq@edunao.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['account_frozen_warning'] = 'A sua conta está congelada devido a saldo de créditos insuficiente. Adicione créditos para continuar a usar as funcionalidades Dixeo AI.';
$string['account_suspended_warning'] = 'A sua conta foi suspensa. Contacte o suporte Dixeo para assistência.';
$string['api_configuration'] = 'Configuração da API';
$string['api_configuration_desc'] = 'Configurar a ligação à API Dixeo AI.';
$string['api_error'] = 'Erro da API: {$a}';
$string['api_key'] = 'Chave API';
$string['api_key_desc'] = 'A sua chave API Dixeo. Obtenha uma no painel Dixeo.';
$string['api_key_not_configured'] = 'A chave API Dixeo não está configurada. Configure-a nas definições do plugin.';
$string['api_url'] = 'URL da API';
$string['api_url_desc'] = 'URL base da API Dixeo. Deve usar HTTPS (predefinido: https://api.dixeo.com).';
$string['assign_submission_empty'] = 'Ainda não há conteúdo de submissão para analisar.';
$string['assign_submission_no_readable_files'] = 'Não foram encontrados ficheiros analisáveis. Formatos suportados: PDF, texto simples (.txt). Submeta ficheiros num destes formatos.';
$string['assign_submission_some_files_not_readable'] = 'Não foi possível analisar o(s) seguinte(s) ficheiro(s) (formato não suportado ou erro de leitura): {$a}.';
$string['assign_submission_unsupported'] = 'Apenas as submissões de texto online e de ficheiro são suportadas para análise. Esta atividade não tem nenhuma das duas ativada.';
$string['assign_ux_authorship_final_incomplete'] = 'A avaliação final de autoria requer a confiança inicial, as perguntas e as respostas.';
$string['assign_ux_authorship_mode_invalid'] = 'Modo de autoria inválido. Use confidence, quiz ou final.';
$string['assign_ux_result_invalid'] = 'A IA propôs uma nota que não se ajusta à configuração de avaliação deste trabalho, pelo que não foi utilizada.';
$string['assign_ux_result_missing'] = 'A resposta da IA estava em falta ou incompleta.';
$string['assign_ux_submission_invalid'] = '{$a}';
$string['cachedef_coursetemplates'] = 'Modelos de estrutura de curso em cache da API Dixeo';
$string['cachedef_installedplugintypes'] = 'Tipos de plugins de atividade instalados em cache para geração Dixeo';
$string['cachedef_moduletypes'] = 'Tipos de módulo em cache da API Dixeo';
$string['configure_api'] = 'Configurar API';
$string['consent_close'] = 'Fechar';
$string['consent_continue'] = 'Continuar';
$string['consent_error_terms_required'] = 'Marque as duas caixas antes de continuar.';
$string['consent_error_version'] = 'Estes termos foram atualizados. Leia a versão atual e continue novamente.';
$string['consent_exit'] = 'Sair';
$string['consent_manage'] = 'Termos e privacidade Dixeo';
$string['consent_manage_intro'] = 'Reveja os termos de utilização e o aviso de privacidade, ou revogue a sua aceitação.';
$string['consent_privacy_body'] = 'Este aviso explica como os seus dados pessoais são usados quando o Dixeo está ativado, conforme exigido pelos artigos 13.º e 14.º do RGPD. Lê-lo não constitui, por si só, um consentimento.

Quem é responsável. {$a->sitename}, a organização que opera este sítio, é o responsável pelo tratamento: decide por que razão e como os seus dados pessoais são usados. Contacto: {$a->contact}. O Dixeo, que fornece os plugins e os serviços de IA, é o subcontratante. Este sítio envia dados para a API Dixeo em {$a->apiurl} para que o Dixeo possa prestar as funções descritas nos termos de utilização. As cópias remotas são conservadas segundo o contrato entre {$a->sitename} e o Dixeo. Este sítio não consegue apagar essas cópias remotas através das ferramentas de privacidade do Moodle. Para questões sobre os serviços do Dixeo, contacte contact@dixeo.com.

Dados que este sítio armazena ou envia, conforme declarado à API de privacidade do Moodle:

- O seu identificador de utilizador Moodle, enviado com os pedidos que inicia
- As mensagens que escreve ao tutor, as instruções e o texto visível da página, para o tutor poder responder no contexto da página
- Títulos e resumos de disciplinas, secções e atividades; instruções; imagens de origem; e ficheiros da disciplina, incluindo texto extraído de pacotes SCORM, carregados para geração, edição de imagens ou sincronização de ficheiros
- Nomes, descrições e definições de estrutura de modelos de disciplina armazenados na API Dixeo
- Identificadores de tarefas, tipos de operação, montantes de créditos e a disciplina ou atividade a que cada tarefa pertence
- Instruções de imagem e estado da tarefa. Os registos locais de tarefas de imagem são apagados 7 dias depois de a tarefa terminar
- O idioma que escolhe para os testes e as lições gerados pelo tutor
- O identificador de utilizador e a hora registados quando alguém ativa ou desativa a sincronização de ficheiros de uma disciplina

Base jurídica. Prestar tutoria, geração, imagens, sincronização de ficheiros, contabilização de créditos e análises de utilização do tutor é necessário para executar os termos de utilização (artigo 6.º, n.º 1, alínea b). Manter registos operacionais para segurança, apoio e contabilização de créditos é do interesse legítimo de {$a->sitename} (artigo 6.º, n.º 1, alínea f).

Destinatários. Os seus dados são partilhados com a API Dixeo e, para os relatórios de créditos, com o pessoal que este sítio autorizou. Os relatórios de utilização do tutor só são visíveis para pessoal autorizado.

Transferências internacionais. Os dados são enviados para a API Dixeo indicada acima. Qualquer transferência para fora do seu país, e as garantias aplicáveis, estão estabelecidas no contrato entre {$a->sitename} e o Dixeo. Este sítio não consegue ver nem descrever o próprio mecanismo de transferência.

Conservação. Os registos locais de tarefas de imagem são conservados durante 7 dias depois de a tarefa terminar. Os outros registos locais mantêm-se enquanto a sua conta existir e são removidos quando os seus dados pessoais são apagados no Moodle. A conservação remota segue o contrato entre {$a->sitename} e o Dixeo.

Os seus direitos. Pode pedir a {$a->sitename} acesso, retificação, apagamento, limitação ou uma cópia portátil dos seus dados e pode opor-se ao tratamento baseado em interesses legítimos. Também pode apresentar reclamação a uma autoridade de controlo. Se este sítio tiver as ferramentas de privacidade do Moodle, use-as para contactar o encarregado de proteção de dados.

Aceitação dos termos. Aceita os termos de utilização para abrir uma disciplina em que o Dixeo está ativado. As análises de utilização do tutor serão registadas. Se não concordar, escolha Sair.

Uso de IA. O Dixeo usa IA para redigir respostas do tutor, conteúdo da disciplina e imagens. Quando um professor o ativa, produz também sugestões de revisão ou classificação de trabalhos para as pessoas da disciplina. Qualquer nota que {$a->sitename} trate como definitiva é controlada pelo professor e pelas regras de avaliação próprias deste sítio.

Os seus dados não são usados para marketing.';
$string['consent_privacy_contact_admin'] = 'o administrador do sítio';
$string['consent_privacy_dataprotection'] = 'Abrir os seus pedidos de privacidade';
$string['consent_privacy_heading'] = 'Aviso de privacidade';
$string['consent_processing_body'] = 'O Dixeo regista análises de utilização do tutor: o número de mensagens, testes de prática e lições que cria, o modo do tutor, a disciplina, a atividade e a hora. O texto das suas mensagens não é armazenado nestes registos. O pessoal autorizado pode ver os números nos relatórios de utilização do tutor.';
$string['consent_processing_checkbox'] = 'A minha utilização do tutor (número de mensagens, modos, disciplinas, atividades e marcas temporais, sem o texto das mensagens) será registada para análises e relatórios de utilização.';
$string['consent_processing_heading'] = 'Análises de utilização';
$string['consent_review'] = 'Rever';
$string['consent_save_processing'] = 'Guardar';
$string['consent_saved_processing'] = 'A sua escolha de análise foi guardada.';
$string['consent_status_accepted'] = 'Aceitou os termos de utilização (versão {$a->version}) em {$a->time}. As análises de utilização do tutor serão registadas (versão {$a->processingversion}) desde {$a->processingtime}.';
$string['consent_status_processing_off'] = 'As análises de utilização do tutor não estão a ser registadas.';
$string['consent_status_processing_on'] = 'As análises de utilização do tutor serão registadas (versão {$a->version}) desde {$a->time}.';
$string['consent_status_terms_accepted'] = 'Aceitou os termos de utilização (versão {$a->version}) em {$a->time}.';
$string['consent_status_terms_none'] = 'Não aceitou os termos de utilização atuais. Uma disciplina em que o Dixeo está ativado pedir-lho-á antes de poder continuar.';
$string['consent_terms_body'] = 'Estes termos são um contrato entre si e {$a->sitename}, a organização que opera este sítio. Aplicam-se sempre que usa o Dixeo numa disciplina.

O Dixeo, fornecedor dos plugins e dos serviços de IA usados neste sítio, oferece tutoria com IA, geração de conteúdo, geração de imagens, sincronização de ficheiros da disciplina e contabilização de créditos nas disciplinas em que está ativado. Ao continuar, aceita usar estas funções ao abrigo destes termos.

Não deve submeter conteúdo ilícito nem conteúdo que não tenha o direito de partilhar. O resultado da IA pode estar incompleto ou inexato. É responsável pela forma como o usa, incluindo qualquer trabalho que entregue para a disciplina.

O Dixeo pode estar indisponível se o serviço for suspenso ou se os créditos se esgotarem. A sincronização de ficheiros e as tarefas de IA dependem de o serviço Dixeo permanecer disponível.

Se não concordar, escolha Sair. Não poderá entrar nesta disciplina enquanto o Dixeo estiver ativado. Pode retirar a sua aceitação a qualquer momento na configuração Dixeo, em As minhas preferências, e a disciplina voltará a pedir-lha. A retirada não apaga o trabalho da disciplina que já criou.

Versão do documento {$a->version}.';
$string['consent_terms_checkbox'] = 'Li e aceito os termos de utilização e tomo conhecimento do aviso de privacidade.';
$string['consent_terms_heading'] = 'Termos de utilização';
$string['consent_title'] = 'Termos de utilização e aviso de privacidade';
$string['consent_withdraw_confirm'] = 'Revogar retira a sua aceitação dos termos de utilização. As análises de utilização do tutor já guardadas são eliminadas. Uma disciplina em que o Dixeo está ativado voltará a pedi-las.';
$string['consent_withdraw_confirm_title'] = 'Revogar a aceitação?';
$string['consent_withdraw_terms'] = 'Revogar';
$string['consent_withdrawn_terms'] = 'A sua aceitação dos termos de utilização foi retirada. Uma disciplina Dixeo voltará a pedir-lha.';
$string['content_image_failed'] = 'Ocorreu um erro';
$string['content_image_generating'] = 'A gerar...';
$string['contentimagetitlefallback'] = 'Imagem de conteúdo';
$string['credit_action_assign_authorship_confidence'] = 'Estimativa de autoria da tarefa';
$string['credit_action_assign_authorship_evaluation'] = 'Avaliação do questionário de autoria da tarefa';
$string['credit_action_assign_authorship_quiz'] = 'Questionário de autoria da tarefa';
$string['credit_action_assign_grade'] = 'Avaliação de tarefa com IA';
$string['credit_action_assign_review'] = 'Revisão de tarefa';
$string['credit_action_course_structure'] = 'Estrutura do curso';
$string['credit_action_edit_module'] = 'Editar módulo';
$string['credit_action_fill_module'] = 'Preencher módulo';
$string['credit_action_generate_module'] = 'Gerar módulo';
$string['credit_action_image_edit'] = 'Editar imagem';
$string['credit_action_image_generate'] = 'Gerar imagem';
$string['credit_action_module_edit'] = 'Editar módulo';
$string['credit_action_module_fill'] = 'Preencher módulo';
$string['credit_action_module_generate'] = 'Gerar módulo';
$string['credit_action_tutor'] = 'Mensagem do tutor';
$string['credit_action_tutor_message'] = 'Mensagem do tutor';
$string['credit_action_tutor_synthesis'] = 'Síntese das conversas dos estudantes';
$string['credit_action_unknown'] = 'Ação desconhecida';
$string['credit_balance'] = 'Saldo de créditos';
$string['credit_component_block_dixeo_designer'] = 'Designer de cursos';
$string['credit_component_block_dixeo_modulegen'] = 'Gerador de módulos';
$string['credit_component_block_dixeo_tutor'] = 'Tutor estudantil';
$string['credit_component_filter_dixeo_imageeditor'] = 'Editor de imagens';
$string['credit_component_local_dixeo'] = 'Núcleo Dixeo';
$string['credit_component_local_dixeo_editor'] = 'Editor de conteúdo';
$string['credit_component_plagiarism_dixeo'] = 'UX de trabalhos';
$string['credit_component_unknown'] = 'Desconhecido';
$string['credit_context_site'] = 'Site';
$string['credit_information'] = 'Informação de créditos';
$string['credit_moduletype_assign'] = 'Trabalho';
$string['credit_moduletype_glossary'] = 'Glossário';
$string['credit_moduletype_h5pactivity'] = 'Atividade H5P';
$string['credit_moduletype_label'] = 'Rótulo';
$string['credit_moduletype_page'] = 'Página';
$string['credit_moduletype_quiz'] = 'Questionário';
$string['credit_moduletype_simplequiz2'] = 'Questionário simples';
$string['credit_moduletype_slideshow'] = 'Apresentação de slides';
$string['credit_report_apply_filters'] = 'Aplicar filtros';
$string['credit_report_breakdown'] = 'Créditos por módulo';
$string['credit_report_column_action'] = 'Ação';
$string['credit_report_column_course'] = 'Curso: Atividade';
$string['credit_report_column_credits'] = 'Créditos';
$string['credit_report_column_date'] = 'Data';
$string['credit_report_column_module'] = 'Componente';
$string['credit_report_column_user'] = 'Utilizador';
$string['credit_report_filter_action'] = 'Ação';
$string['credit_report_filter_component'] = 'Componente';
$string['credit_report_filter_course'] = 'Curso';
$string['credit_report_filter_course_placeholder'] = 'Pesquisar cursos…';
$string['credit_report_filter_moduletype'] = 'Tipo de atividade';
$string['credit_report_filter_placeholder'] = 'Pesquisar ou selecionar…';
$string['credit_report_filter_user'] = 'Utilizador';
$string['credit_report_filter_user_placeholder'] = 'Pesquisar utilizadores…';
$string['credit_report_filters'] = 'Filtros';
$string['credit_report_histogram'] = 'Créditos ao longo do tempo';
$string['credit_report_kpi_courses'] = 'Total de cursos';
$string['credit_report_kpi_credits'] = 'Total de créditos';
$string['credit_report_kpi_rows'] = 'Total de transações';
$string['credit_report_kpi_users'] = 'Total de utilizadores';
$string['credit_report_last_synced'] = 'Última sincronização: {$a}';
$string['credit_report_link_desc'] = 'Requer a capacidade local/dixeo:manage ou local/dixeo:viewusage ao nível do site. O relatório e a exportação incluem nomes de utilizadores e cursos de todo o site.';
$string['credit_report_never_synced'] = 'Nunca sincronizado';
$string['credit_report_next_period'] = 'Período seguinte';
$string['credit_report_no_rows'] = 'Não foram encontrados registos de utilização de créditos para o período e filtros selecionados.';
$string['credit_report_period'] = 'Período';
$string['credit_report_prev_period'] = 'Período anterior';
$string['credit_report_range_too_long'] = 'Os intervalos de datas personalizados não podem exceder um ano.';
$string['credit_report_refresh'] = 'Atualizar agora';
$string['credit_report_reset_filters'] = 'Repor';
$string['credit_report_summary'] = 'Resumo';
$string['credit_report_sync_busy'] = 'A utilização de créditos está a ser sincronizada. Recarregue a página dentro de um minuto para ver os dados mais recentes.';
$string['credit_report_sync_done'] = 'A utilização de créditos está sincronizada.';
$string['credit_report_sync_failed'] = 'Não foi possível sincronizar a utilização de créditos. O relatório mostra os dados guardados em {$a}.';
$string['credit_report_sync_failed_never'] = 'Não foi possível sincronizar a utilização de créditos. Ainda não foram sincronizados dados.';
$string['credit_report_sync_throttled'] = 'A utilização de créditos foi sincronizada há menos de um minuto.';
$string['credit_report_view_custom'] = 'Intervalo personalizado';
$string['credit_report_view_month'] = 'Mês';
$string['credit_report_view_week'] = 'Semana';
$string['credit_usage_report_nav'] = 'Utilização de créditos Dixeo';
$string['credit_user_unknown'] = 'Desconhecido';
$string['credits'] = 'créditos';
$string['current_balance'] = 'Saldo atual';
$string['current_balance_desc'] = 'O seu saldo de créditos Dixeo atual. Os créditos são usados para operações de IA.';
$string['day_fri'] = 'Sex';
$string['day_mon'] = 'Seg';
$string['day_sat'] = 'Sáb';
$string['day_sun'] = 'Dom';
$string['day_thu'] = 'Qui';
$string['day_tue'] = 'Ter';
$string['day_wed'] = 'Qua';
$string['description'] = 'Descrição';
$string['designerstructurevalidate_aggregate_prefix_section'] = 'Secção {$a->section}, atividade {$a->module}:';
$string['designerstructurevalidate_aggregate_prefix_section_only'] = 'Secção {$a->section}:';
$string['designerstructurevalidate_course_summary_too_long'] = 'O resumo do curso é demasiado longo (máximo {$a->max} caracteres).';
$string['designerstructurevalidate_course_title_required'] = 'O título do curso é um campo obrigatório.';
$string['designerstructurevalidate_course_title_too_long'] = 'O título do curso deve ter no máximo {$a->max} caracteres.';
$string['designerstructurevalidate_fill_instructions_too_long'] = 'As instruções enviadas à IA são demasiado longas (máximo {$a->max} caracteres).';
$string['designerstructurevalidate_instructions_api_min'] = 'As instruções devem ter pelo menos {$a->min} caracteres.';
$string['designerstructurevalidate_invalid_root'] = 'Os dados da estrutura do curso são inválidos.';
$string['designerstructurevalidate_module_instructions_required'] = 'As instruções para a IA são obrigatórias (pelo menos {$a->min} caracteres).';
$string['designerstructurevalidate_module_instructions_too_long'] = 'As instruções são demasiado longas (máximo {$a->max} caracteres).';
$string['designerstructurevalidate_module_invalid'] = 'O módulo na posição {$a->module} na secção {$a->section} é inválido.';
$string['designerstructurevalidate_module_summary_placeholder'] = 'Substitua o resumo predefinido por uma descrição real do que esta atividade abrange.';
$string['designerstructurevalidate_module_summary_too_long'] = 'O resumo da atividade é demasiado longo (máximo {$a->max} caracteres).';
$string['designerstructurevalidate_module_title_placeholder'] = 'Substitua o título predefinido «Nova página» por um nome de atividade real.';
$string['designerstructurevalidate_module_title_required'] = 'O título da atividade é um campo obrigatório.';
$string['designerstructurevalidate_module_title_too_long'] = 'O título da atividade é demasiado longo (máximo {$a->max} caracteres).';
$string['designerstructurevalidate_module_type_not_usable'] = 'O tipo «{$a->type}» não pode ser usado neste site (plugin em falta ou biblioteca de conteúdos necessária).';
$string['designerstructurevalidate_module_type_required'] = 'O tipo de atividade é um campo obrigatório.';
$string['designerstructurevalidate_modules_not_array'] = 'A lista de módulos da secção {$a} é inválida.';
$string['designerstructurevalidate_section_invalid'] = 'A secção {$a} na estrutura é inválida.';
$string['designerstructurevalidate_section_summary_too_long'] = 'O resumo da secção é demasiado longo (máximo {$a->max} caracteres).';
$string['designerstructurevalidate_section_title_too_long'] = 'O título da secção é demasiado longo (máximo {$a->max} caracteres).';
$string['designerstructurevalidate_section_too_many_modules'] = 'A secção {$a->section} tem demasiadas atividades (máximo {$a->max}).';
$string['designerstructurevalidate_sections_not_array'] = 'A lista de secções da estrutura do curso é inválida.';
$string['designerstructurevalidate_too_many_modules'] = 'O curso tem demasiadas atividades (máximo {$a}).';
$string['designerstructurevalidate_too_many_sections'] = 'O curso tem demasiadas secções (máximo {$a}).';
$string['disabled_block_course'] = 'Este bloco não está disponível porque o Dixeo foi desativado para este curso.';
$string['disabled_block_site'] = 'Este bloco não está disponível porque o Dixeo foi desativado. Pode pedir a um administrador para o ativar.';
$string['dixeo:contentimageedit'] = 'Editar imagens de conteúdo incorporadas com IA';
$string['dixeo:contentimagegenerate'] = 'Gerar imagens de conteúdo incorporadas com IA';
$string['dixeo:create'] = 'Criar cursos com o Designer de Cursos';
$string['dixeo:edit'] = 'Editar módulos existentes com IA';
$string['dixeo:generate'] = 'Gerar novos módulos com IA (página, etiqueta, questionário, glossário)';
$string['dixeo:manage'] = 'Gerir definições Dixeo e ver relatórios';
$string['dixeo:syncfiles'] = 'Ativar, desativar ou acionar a sincronização de ficheiros do curso Dixeo para a API externa';
$string['dixeo:viewtutorusage'] = 'Ver relatório de utilização do tutor nos cursos';
$string['dixeo:viewtutorusagesite'] = 'Ver relatório de utilização do tutor em todo o site';
$string['dixeo:viewusage'] = 'Ver relatórios de utilização de créditos em todo o site e exportar dados';
$string['dixeo_course_image_unsupported_type'] = 'Tipo de imagem gerada não suportado.';
$string['dixeo_image_generation_disabled'] = 'A geração de imagens está desativada nas definições do site.';
$string['dixeo_image_job_empty_result'] = 'A tarefa de imagem não devolveu dados de imagem.';
$string['dixeo_image_job_failed'] = 'A geração da imagem falhou. Tente novamente.';
$string['dixeo_image_job_locked'] = 'Já existe uma tarefa de imagem em curso para esta imagem.';
$string['dixeo_image_not_eligible'] = 'Esta imagem não pode ser editada.';
$string['dixeo_pluginfile_not_found'] = 'Não foi possível ler o ficheiro de imagem a partir do armazenamento.';
$string['dsl_error'] = 'Falha na criação do módulo: {$a}';
$string['editorimageorphaned'] = 'Image removed from editor content before completion';
$string['enabled'] = 'Ativar Dixeo';
$string['enabled_help'] = 'Ativar ou desativar as funcionalidades Dixeo globalmente.';
$string['error:activity_not_available'] = 'O tipo de atividade {$a} não está instalado ou não está ativado.';
$string['error:api_url_https_required'] = 'O URL da API Dixeo deve ser um endereço HTTPS absoluto (por exemplo https://api.dixeo.com).';
$string['error:authentication'] = 'Autenticação falhou. Verifique a sua chave API.';
$string['error:busy'] = 'O serviço de IA está ocupado. Tente novamente dentro de alguns minutos.';
$string['error:consent_loggedinas'] = 'Iniciou sessão como outro utilizador. Apenas esse utilizador pode aceitar ou retirar os Termos de utilização da Dixeo.';
$string['error:consent_not_current'] = 'Isto não foi enviado para a Dixeo porque os Termos de utilização atuais da Dixeo não foram aceites.';
$string['error:consent_subject_not_current'] = 'Este estudante não aceitou os Termos de utilização atuais da Dixeo, pelo que o seu trabalho não pode ser enviado para a Dixeo.';
$string['error:consentrequired'] = 'Aceite os Termos de utilização atuais da Dixeo na página do curso para continuar.';
$string['error:content_rejected'] = 'O modelo recusou a instrução. Reformule-a e tente novamente.';
$string['error:content_too_long'] = 'Este conteúdo é demasiado grande para ser editado com o Dixeo AI (máximo {$a}).';
$string['error:dixeo_disabled'] = 'O Dixeo está desligado.';
$string['error:generation_incomplete'] = 'O Dixeo não conseguiu gerar um questionário válido a partir destas instruções. Tente novamente ou verifique o número de opções e de respostas corretas que pediu. Não foi criada nenhuma atividade.';
$string['error:generation_not_allowed'] = 'A pessoa que solicitou esta atividade já não pode gerar atividades neste curso.';
$string['error:image_dimensions'] = 'A imagem é demasiado grande. Cada lado deve ter no máximo {$a->dimension} píxeis e a imagem no máximo {$a->megapixels} megapíxeis.';
$string['error:image_edit_source'] = 'Esta imagem não pode ser editada com a IA da Dixeo. Deve ser uma imagem PNG, JPEG ou WebP com no máximo {$a->size} e {$a->dimension} píxeis por lado.';
$string['error:instructions_too_long'] = 'As instruções devem ter no máximo {$a} caracteres.';
$string['error:job_not_found'] = 'O trabalho solicitado não foi encontrado.';
$string['error:job_quota_exceeded'] = 'Enviou demasiados pedidos à Dixeo para esta atividade recentemente. Tente novamente mais tarde.';
$string['error:module_type_mismatch'] = 'O tipo de atividade gerado não corresponde ao tipo solicitado.';
$string['error:notslideshow'] = 'O módulo da disciplina não é uma atividade de apresentação.';
$string['error:payment_required'] = 'Créditos insuficientes. Adicione créditos para continuar.';
$string['error:prompt_too_long'] = 'A descrição da imagem deve ter no máximo {$a} caracteres.';
$string['error:scope_unavailable'] = 'Este tópico não está disponível. Escolha outra secção ou outra atividade.';
$string['error:slidenotinslideshow'] = 'O diapositivo solicitado não pertence a esta apresentação.';
$string['error:tutor_synthesis_busy'] = 'Já está a ser pedida uma síntese. Tente novamente dentro de momentos.';
$string['error:tutor_synthesis_unavailable'] = 'Este serviço não está disponível. Contacte o administrador.';
$string['error:unavailable'] = 'O serviço de IA está temporariamente indisponível. Tente novamente mais tarde.';
$string['error:unexpected'] = 'Ocorreu um erro. Tente novamente ou peça ao administrador para verificar os registos do site.';
$string['error:validation_failed'] = 'O pedido é inválido. Verifique os valores e tente novamente.';
$string['error_connection'] = 'A ligação ao servidor foi perdida. Verifique a sua rede e tente novamente.';
$string['error_connection_synthesis'] = 'A ligação foi perdida durante o pedido da síntese. A síntese pode ter sido iniciada mesmo assim: recarregue a página antes de a pedir novamente.';
$string['error_unexpected'] = 'Algo correu mal. Tente novamente ou contacte o administrador.';
$string['event_credit_usage_refreshed'] = 'Utilização de créditos atualizada';
$string['eventcreditreportexported'] = 'Relatório de utilização de créditos exportado';
$string['eventcreditreportexporteddesc'] = 'O utilizador com id \'{$a->userid}\' exportou o relatório de utilização de créditos (vista={$a->view}, formato={$a->dataformat}, linhas={$a->rowcount}).';
$string['eventcreditreportviewed'] = 'Relatório de utilização de créditos visualizado';
$string['eventcreditreportvieweddesc'] = 'O utilizador com id \'{$a->userid}\' visualizou o relatório de utilização de créditos (vista={$a->view}, linhas={$a->rowcount}).';
$string['eventfilesyncdisabled'] = 'Sincronização de ficheiros Dixeo do curso desativada';
$string['eventfilesyncdisableddesc'] = 'O utilizador com id \'{$a->userid}\' desativou a sincronização de ficheiros Dixeo para o curso com id \'{$a->courseid}\' (removefiles={$a->removefiles}, remotedelete={$a->remotedeletestatus}).';
$string['eventfilesyncenabled'] = 'Sincronização de ficheiros Dixeo do curso ativada';
$string['eventfilesyncenableddesc'] = 'O utilizador com id \'{$a->userid}\' ativou a sincronização de ficheiros Dixeo para o curso com id \'{$a->courseid}\'.';
$string['eventfilesynctriggered'] = 'Sincronização de ficheiros Dixeo do curso acionada';
$string['eventfilesynctriggereddesc'] = 'O utilizador com id \'{$a->userid}\' acionou a sincronização de ficheiros Dixeo para o curso com id \'{$a->courseid}\'.';
$string['eventjobcancelled'] = 'Trabalho Dixeo cancelado';
$string['eventjobcancelleddesc'] = 'O utilizador com id \'{$a->userid}\' cancelou o trabalho Dixeo \'{$a->jobid}\' do curso com id \'{$a->courseid}\'.';
$string['eventprivacyrequestfailed'] = 'Pedido de privacidade Dixeo falhou';
$string['eventprivacyrequestfaileddesc'] = 'Um pedido de privacidade relativo a {$a->component} não pôde ser concluído na API Dixeo para o utilizador com id \'{$a->userid}\' (errorcode=\'{$a->errorcode}\').';
$string['eventsettingupdated'] = 'Definição Dixeo atualizada';
$string['eventsettingupdateddesc'] = 'O utilizador com id \'{$a->userid}\' atualizou a definição Dixeo \'{$a->component}/{$a->name}\' no contexto com id \'{$a->contextid}\'.';
$string['eventtutorusagereportexported'] = 'Relatório de utilização do tutor exportado';
$string['eventtutorusagereportexporteddesc'] = 'O utilizador {$a->userid} exportou o relatório de utilização do tutor (nível: {$a->level}, vista: {$a->view}, formato: {$a->dataformat}, linhas: {$a->rowcount}).';
$string['eventtutorusagereportviewed'] = 'Relatório de utilização do tutor visualizado';
$string['eventtutorusagereportvieweddesc'] = 'O utilizador {$a->userid} visualizou o relatório de utilização do tutor (nível: {$a->level}, vista: {$a->view}, linhas: {$a->rowcount}).';
$string['feedback_correct'] = 'Muito bem, acertou nesta resposta. Continue assim!';
$string['feedback_incorrect'] = 'Não foi desta vez. Rever o tema vai ajudá-lo a melhorar.';
$string['feedback_partial'] = 'Está no caminho certo. Reveja o material e vai conseguir.';
$string['file_synchronization'] = 'Sincronização de ficheiros';
$string['files'] = 'ficheiros';
$string['filesync_disable_remove'] = 'Desativar e limpar dados de sincronização';
$string['filesync_enable'] = 'Ativar sincronização';
$string['filesync_enabled'] = 'Sincronização de ficheiros';
$string['filesync_enabled_default'] = 'Sincronização de ficheiros para cursos novos';
$string['filesync_enabled_default_help'] = 'Ativa a sincronização de ficheiros para cursos novos (os cursos existentes não são afetados). O Designer de Cursos tem de sincronizar os ficheiros durante a geração do curso; se esta definição estiver desativada, a sincronização automática fica em pausa quando o curso estiver pronto.';
$string['filesync_enabled_help'] = 'Ative ou pause a sincronização de ficheiros deste curso. Pausar mantém os ficheiros já sincronizados.';
$string['filesync_failed'] = 'Falha na sincronização de ficheiros: {$a}';
$string['filesync_file_empty'] = 'Este ficheiro está vazio e não foi sincronizado.';
$string['filesync_file_error'] = 'Não foi possível sincronizar este ficheiro.';
$string['filesync_file_notext'] = 'Este ficheiro não contém texto legível e não foi sincronizado.';
$string['filesync_file_notext_pdf'] = 'Este PDF contém apenas imagens e nenhum texto legível, pelo que não foi sincronizado.';
$string['filesync_file_retry'] = 'Não foi possível enviar este ficheiro para o Dixeo. Será enviado novamente numa próxima sincronização.';
$string['filesync_file_too_large'] = 'Este ficheiro tem mais de 20 MB e não foi sincronizado.';
$string['filesync_file_unmanaged'] = 'Este ficheiro não é sincronizado.';
$string['filesync_file_unsupported'] = 'Este tipo de ficheiro não é sincronizado. O Dixeo sincroniza ficheiros PDF, DOCX, TXT e PPTX.';
$string['filesync_files_count'] = '{$a} ficheiros sincronizados';
$string['filesync_files_count_partial'] = 'Ficheiros sincronizados: {$a->synced}, excluídos: {$a->skipped}';
$string['filesync_pause'] = 'Pausar sincronização';
$string['filesync_pending_deletion'] = 'A eliminação remota de ficheiros deste curso ainda está pendente';
$string['filesync_pill'] = 'Localização do indicador de estado';
$string['filesync_pill_coursetitle'] = 'Título do curso';
$string['filesync_pill_footer'] = 'Rodapé';
$string['filesync_pill_help'] = 'Onde o indicador de estado Dixeo aparece na página do curso.';
$string['filesync_pill_hidden'] = 'Oculto';
$string['filesync_progress'] = '{$a}% concluído';
$string['filesync_resync'] = 'Sincronizar agora';
$string['filesync_status_disabled'] = 'Sincronização desativada';
$string['filesync_status_error'] = 'Erro de sincronização';
$string['filesync_status_none'] = 'Nenhum ficheiro sincronizado';
$string['filesync_status_outdated'] = 'Conteúdo alterado, sincronização necessária';
$string['filesync_status_partial'] = 'Ficheiros sincronizados, alguns ficheiros excluídos';
$string['filesync_status_paused'] = 'Sincronização em pausa';
$string['filesync_status_pending_deletion'] = 'Eliminação remota de ficheiros pendente';
$string['filesync_status_synchronized'] = 'Ficheiros sincronizados';
$string['filesync_status_syncing'] = 'A sincronizar ficheiros...';
$string['filesync_timeout'] = 'A sincronização de ficheiros expirou antes de os ficheiros do curso serem indexados';
$string['filesync_title'] = 'Sincronização de ficheiros Dixeo';
$string['filesync_uptodate'] = 'Curso já atualizado';
$string['generation_language'] = 'Idioma de geração';
$string['generation_language_desc'] = 'Idioma dos testes e das lições gerados pelo tutor. Por predefinição, o seu idioma preferido.';
$string['generation_output_language'] = 'IDIOMA: Gere todo o conteúdo para o aluno (perguntas, respostas, texto da lição e títulos) em {$a->language}.';
$string['image_generation'] = 'Geração de imagens';
$string['image_generation_content_mode'] = 'Imagens de conteúdo';
$string['image_generation_content_mode_disabled'] = 'Desativado';
$string['image_generation_content_mode_generate'] = 'Gerar';
$string['image_generation_content_mode_generate_edit'] = 'Gerar e editar';
$string['image_generation_content_mode_help'] = 'Controla as ações de imagem por IA para imagens no conteúdo de atividades, como Páginas e Livros.';
$string['image_generation_course_mode'] = 'Imagens do curso';
$string['image_generation_course_mode_disabled'] = 'Desativado';
$string['image_generation_course_mode_generate'] = 'Gerar';
$string['image_generation_course_mode_generate_edit'] = 'Gerar e editar';
$string['image_generation_course_mode_help'] = 'Controla as ações de imagem por IA para a imagem de resumo do curso.';
$string['image_generation_mode_disabled'] = 'Desativado';
$string['image_generation_mode_generate'] = 'Gerar';
$string['image_generation_mode_generate_edit'] = 'Gerar e editar';
$string['image_generation_section_mode'] = 'Imagens da secção';
$string['image_generation_section_mode_disabled'] = 'Desativado';
$string['image_generation_section_mode_generate'] = 'Gerar';
$string['image_generation_section_mode_generate_edit'] = 'Gerar e editar';
$string['image_generation_section_mode_help'] = 'Controla as ações de imagem por IA para imagens de capítulo ou secção.';
$string['last_sync'] = 'Última sincronização';
$string['messageprovider:privacyfailure'] = 'Pedidos de privacidade Dixeo falhados';
$string['namespace'] = 'Espaço de nomes';
$string['namespace_desc'] = 'Apenas necessário quando vários sites Moodle partilham a mesma chave API. Cada site deve usar um espaço de nomes diferente (ex.: "production", "staging", "site1") para manter os dados separados. Deixe "default" se este for o único site a usar esta chave API.';
$string['overview'] = 'Visão geral Dixeo';
$string['pagination'] = 'Navegação de páginas';
$string['period'] = 'Período';
$string['pluginname'] = 'Dixeo AI';
$string['practice_quiz_default_title'] = 'Questionário de prática';
$string['practice_quiz_difficulty_easy'] = 'fácil (recordação básica, conceitos simples, adequado para principiantes)';
$string['practice_quiz_difficulty_hard'] = 'difícil (aplicação exigente, análise ou síntese de conceitos avançados)';
$string['practice_quiz_difficulty_medium'] = 'médio (profundidade moderada que exige compreensão para além da simples recordação)';
$string['practice_quiz_error_invalid_result'] = 'Resultado do trabalho inválido.';
$string['practice_quiz_error_job_not_completed'] = 'O trabalho não está concluído. Estado: {$a->status}';
$string['practice_quiz_error_no_questions'] = 'Não há perguntas no resultado do trabalho.';
$string['practice_quiz_error_wrong_module_type'] = 'O trabalho não é uma geração simplequiz2.';
$string['practice_quiz_instructions'] = 'Gere um questionário de prática para {$a->scopedescription}.

REQUISITOS OBRIGATÓRIOS — deve segui-los exatamente:
1. NÚMERO DE PERGUNTAS: O array "questions" DEVE conter exatamente {$a->count} perguntas. Não produza {$a->count} menos um, {$a->count} mais um, nem qualquer outro número — exatamente {$a->count}.
2. NÍVEL DE DIFICULDADE: Cada pergunta DEVE ter dificuldade {$a->difficultylabel}.
3. FORMATO: Cada pergunta DEVE ser de escolha múltipla com 3 ou 4 opções de resposta e exatamente uma resposta correta.

Antes de terminar, verifique se o comprimento do array questions é {$a->count} e se todas as perguntas correspondem ao nível de dificuldade {$a->difficulty}.
Concentre-se no contexto do curso fornecido.';
$string['practice_quiz_scope_activity_description'] = 'a atividade «{$a->name}»';
$string['practice_quiz_scope_course_description'] = 'o curso completo «{$a->name}»';
$string['practice_quiz_scope_section_description'] = 'a secção «{$a->name}»';
$string['preferences_delete_conversation'] = 'Eliminar a conversa do tutor';
$string['preferences_delete_conversation_desc'] = 'Isto elimina apenas a sua conversa com o tutor na disciplina atual. As conversas nas outras disciplinas mantêm-se.';
$string['preferences_link'] = 'Preferências Dixeo';
$string['privacy:metadata:consent'] = 'Registos da aceitação dos termos de utilização, com o utilizador, a hora e o aviso que foi mostrado.';
$string['privacy:metadata:consent:action'] = 'Se o utilizador concedeu ou retirou a aceitação.';
$string['privacy:metadata:consent:documentid'] = 'O aviso guardado a que esta decisão se refere.';
$string['privacy:metadata:consent:timecreated'] = 'Quando o utilizador concedeu ou retirou a escolha.';
$string['privacy:metadata:consent:userid'] = 'Utilizador a quem o registo pertence.';
$string['privacy:metadata:course_ai'] = 'Configuração e estado da sincronização de ficheiros AI por curso.';
$string['privacy:metadata:course_ai:courseid'] = 'O curso a que pertence esta configuração de sincronização.';
$string['privacy:metadata:course_ai:disabledat'] = 'A hora em que a sincronização de ficheiros foi desativada.';
$string['privacy:metadata:course_ai:disabledby'] = 'O utilizador que desativou a sincronização de ficheiros para o curso.';
$string['privacy:metadata:course_ai:enabled'] = 'Se a sincronização de ficheiros está ativada para o curso.';
$string['privacy:metadata:course_ai:enabledat'] = 'A hora em que a sincronização de ficheiros foi ativada.';
$string['privacy:metadata:course_ai:enabledby'] = 'O utilizador que ativou a sincronização de ficheiros para o curso.';
$string['privacy:metadata:course_ai:errormessage'] = 'A última mensagem de erro de sincronização, se houver.';
$string['privacy:metadata:course_ai:syncstatus'] = 'O estado atual da sincronização.';
$string['privacy:metadata:course_ai:timecreated'] = 'A hora de criação do registo de sincronização.';
$string['privacy:metadata:course_ai:timemodified'] = 'A hora da última alteração do registo de sincronização.';
$string['privacy:metadata:credit_usage'] = 'Registos de utilização de créditos Dixeo sincronizados, enriquecidos com contexto Moodle.';
$string['privacy:metadata:credit_usage:amount'] = 'O montante assinado da transação.';
$string['privacy:metadata:credit_usage:cmid'] = 'O id do módulo do curso quando conhecido.';
$string['privacy:metadata:credit_usage:component'] = 'O componente Dixeo de origem.';
$string['privacy:metadata:credit_usage:contextid'] = 'O contexto Moodle quando conhecido.';
$string['privacy:metadata:credit_usage:courseid'] = 'O curso quando conhecido.';
$string['privacy:metadata:credit_usage:credits'] = 'O montante normalizado de utilização de créditos.';
$string['privacy:metadata:credit_usage:description'] = 'A descrição da transação da API.';
$string['privacy:metadata:credit_usage:jobid'] = 'O identificador remoto do trabalho Dixeo quando disponível.';
$string['privacy:metadata:credit_usage:jobtype'] = 'O tipo de trabalho da API quando disponível.';
$string['privacy:metadata:credit_usage:moduletype'] = 'O tipo de atividade Moodle quando conhecido.';
$string['privacy:metadata:credit_usage:operation'] = 'A operação local de recurso.';
$string['privacy:metadata:credit_usage:timecreated'] = 'A data/hora da transação.';
$string['privacy:metadata:credit_usage:timesynced'] = 'Quando a linha foi sincronizada pela última vez.';
$string['privacy:metadata:credit_usage:transactionid'] = 'O identificador remoto da transação Dixeo.';
$string['privacy:metadata:credit_usage:type'] = 'O tipo de transação.';
$string['privacy:metadata:credit_usage:userid'] = 'O utilizador que iniciou a operação quando conhecido.';
$string['privacy:metadata:external:context'] = 'Contexto de curso, secção ou módulo fornecido para geração ou edição.';
$string['privacy:metadata:external:courseid'] = 'O ID do curso Moodle associado ao pedido.';
$string['privacy:metadata:external:description'] = 'Descrição legível de um modelo de estrutura de curso armazenado na API Dixeo.';
$string['privacy:metadata:external:files'] = 'Ficheiros do curso, texto SCORM extraído e manifestos de ficheiros relacionados carregados para sincronização ou RAG.';
$string['privacy:metadata:external:images'] = 'Imagens de origem (por exemplo do curso ou secção) enviadas ao pedir uma edição de imagem com IA.';
$string['privacy:metadata:external:instructions'] = 'Instruções ou prompts usados para orientar o processamento de IA.';
$string['privacy:metadata:external:message'] = 'Mensagens do tutor ou do utilizador submetidas para processamento de IA.';
$string['privacy:metadata:external:moduletype'] = 'O tipo de módulo de atividade solicitado para geração.';
$string['privacy:metadata:external:name'] = 'Nome de apresentação de um modelo de estrutura de curso armazenado na API Dixeo.';
$string['privacy:metadata:external:namespace'] = 'O espaço de nomes do site usado para separar os dados desta instância Moodle na API Dixeo.';
$string['privacy:metadata:external:pagecontext'] = 'Texto ou contexto visível da página enviado com as mensagens do tutor para fundamentar a resposta da IA.';
$string['privacy:metadata:external:summary'] = 'Resumo do curso ou da secção usado como entrada para a geração de imagens.';
$string['privacy:metadata:external:templatedefinition'] = 'Definição estruturada de um modelo de curso (secções e slots de atividades) enviada ou armazenada na API Dixeo.';
$string['privacy:metadata:external:templateid'] = 'Identificador de um modelo de estrutura de curso usado ao gerar um esquema de curso.';
$string['privacy:metadata:external:title'] = 'Título do curso ou da secção usado como entrada para a geração de imagens.';
$string['privacy:metadata:external:userid'] = 'O ID de utilizador Moodle associado ao pedido (por exemplo conversas do tutor).';
$string['privacy:metadata:externalpurpose'] = 'Os dados são enviados para a API Dixeo AI para geração de conteúdo, tutoria, imagens, relatórios de créditos e sincronização de ficheiros. A retenção e eliminação remotas são geridas pela Dixeo segundo o contrato institucional; este plugin não pode eliminar cópias remotas através dos fluxos de privacidade do Moodle.';
$string['privacy:metadata:image_job'] = 'Async image generation and editing jobs for course content and structure.';
$string['privacy:metadata:image_job:courseid'] = 'The course the image job belongs to.';
$string['privacy:metadata:image_job:errormessage'] = 'O código ou a mensagem de falha quando a tarefa de imagem falhou.';
$string['privacy:metadata:image_job:jobid'] = 'The remote Dixeo job identifier.';
$string['privacy:metadata:image_job:prompt'] = 'The image generation or edit prompt.';
$string['privacy:metadata:image_job:status'] = 'The current status of the image job.';
$string['privacy:metadata:image_job:timecreated'] = 'The time when the image job record was created.';
$string['privacy:metadata:image_job:timemodified'] = 'The time when the image job record was last modified.';
$string['privacy:metadata:image_job:userid'] = 'The user who started the image job.';
$string['privacy:metadata:jobs'] = 'Registos locais que associam trabalhos remotos da Dixeo AI a cursos e utilizadores Moodle.';
$string['privacy:metadata:jobs:accessmode'] = 'Se o trabalho é limitado ao iniciador ou partilhado no curso para controlo de acesso.';
$string['privacy:metadata:jobs:cmid'] = 'O id do módulo do curso quando conhecido.';
$string['privacy:metadata:jobs:component'] = 'O componente Dixeo de origem do trabalho.';
$string['privacy:metadata:jobs:contextid'] = 'O contexto Moodle quando conhecido.';
$string['privacy:metadata:jobs:courseid'] = 'O curso a que o trabalho está associado.';
$string['privacy:metadata:jobs:jobid'] = 'O identificador remoto do trabalho Dixeo.';
$string['privacy:metadata:jobs:moduletype'] = 'O tipo de atividade Moodle quando conhecido.';
$string['privacy:metadata:jobs:namespace'] = 'O namespace da API Dixeo usado para o trabalho.';
$string['privacy:metadata:jobs:operation'] = 'O tipo de operação lógica do trabalho.';
$string['privacy:metadata:jobs:timecreated'] = 'A hora em que a associação local do trabalho foi criada.';
$string['privacy:metadata:jobs:userid'] = 'O utilizador que iniciou o trabalho.';
$string['privacy:metadata:preference:generation_language'] = 'O idioma escolhido para os testes e as lições gerados pelo tutor.';
$string['privacy:metadata:tutor_synthesis'] = 'Síntese do curso das conversas dos estudantes com o tutor. O texto é um agregado e não está ligado a um estudante.';
$string['privacy:metadata:tutor_synthesis:courseid'] = 'O curso a que a síntese pertence';
$string['privacy:metadata:tutor_synthesis:status'] = 'Se a síntese está pendente, pronta ou falhou';
$string['privacy:metadata:tutor_synthesis:timecreated'] = 'Quando a síntese foi pedida';
$string['privacy:metadata:tutor_synthesis:userid'] = 'O docente que pediu a síntese';
$string['privacy:metadata:tutor_usage_daily'] = 'Totais diários de utilização do tutor por curso e utilizador';
$string['privacy:metadata:tutor_usage_daily:courseid'] = 'O id do curso';
$string['privacy:metadata:tutor_usage_daily:daystart'] = 'O dia coberto pelo agregado';
$string['privacy:metadata:tutor_usage_daily:lastactive'] = 'Carimbo de data/hora da última atividade';
$string['privacy:metadata:tutor_usage_daily:lessoncreated'] = 'Lições Teach criadas';
$string['privacy:metadata:tutor_usage_daily:messages'] = 'Contagem de mensagens do dia';
$string['privacy:metadata:tutor_usage_daily:msgguide'] = 'Mensagens enviadas no modo guia';
$string['privacy:metadata:tutor_usage_daily:msgnormal'] = 'Mensagens enviadas no modo normal';
$string['privacy:metadata:tutor_usage_daily:msgquiz'] = 'Mensagens enviadas no modo questionário';
$string['privacy:metadata:tutor_usage_daily:msgteach'] = 'Mensagens enviadas no modo Teach';
$string['privacy:metadata:tutor_usage_daily:quizcreated'] = 'Questionários de prática criados';
$string['privacy:metadata:tutor_usage_daily:slot'] = 'Mensagens enviadas num intervalo de três horas do dia';
$string['privacy:metadata:tutor_usage_daily:userid'] = 'O id do utilizador';
$string['privacy:metadata:tutor_usage_event'] = 'Eventos de utilização do tutor';
$string['privacy:metadata:tutor_usage_event:cmid'] = 'O id do módulo do curso quando conhecido';
$string['privacy:metadata:tutor_usage_event:courseid'] = 'O curso onde o evento ocorreu';
$string['privacy:metadata:tutor_usage_event:eventtype'] = 'O tipo de evento de utilização do tutor';
$string['privacy:metadata:tutor_usage_event:mode'] = 'O modo de interação do tutor';
$string['privacy:metadata:tutor_usage_event:timecreated'] = 'Quando o evento foi registado';
$string['privacy:metadata:tutor_usage_event:userid'] = 'O utilizador que desencadeou o evento do tutor';
$string['privacy:metadata:tutor_usage_open'] = 'Sessões de tutor abertas';
$string['privacy:metadata:tutor_usage_open:courseid'] = 'O id do curso';
$string['privacy:metadata:tutor_usage_open:lastmessage'] = 'Carimbo de data/hora da última mensagem';
$string['privacy:metadata:tutor_usage_open:messagecount'] = 'Mensagens até agora na sessão';
$string['privacy:metadata:tutor_usage_open:timestart'] = 'Hora de início da sessão';
$string['privacy:metadata:tutor_usage_open:userid'] = 'O id do utilizador';
$string['privacy:metadata:tutor_usage_session'] = 'Sessões de utilização do tutor fechadas';
$string['privacy:metadata:tutor_usage_session:courseid'] = 'O id do curso';
$string['privacy:metadata:tutor_usage_session:duration'] = 'Duração da sessão em segundos';
$string['privacy:metadata:tutor_usage_session:messagecount'] = 'Mensagens na sessão';
$string['privacy:metadata:tutor_usage_session:timeend'] = 'Hora de fim da sessão';
$string['privacy:metadata:tutor_usage_session:timestart'] = 'Hora de início da sessão';
$string['privacy:metadata:tutor_usage_session:userid'] = 'O id do utilizador';
$string['privacy:path:consent'] = 'Escolhas sobre termos e privacidade';
$string['privacy:path:conversation'] = 'Conversa do tutor';
$string['privacy:path:course_ai'] = 'Sincronização AI do curso';
$string['privacy:path:credit_usage'] = 'Utilização de créditos';
$string['privacy:path:image_jobs'] = 'Dixeo image jobs';
$string['privacy:path:jobs'] = 'Trabalhos Dixeo AI';
$string['privacy:path:tutor_synthesis'] = 'Síntese das conversas dos estudantes';
$string['privacy:path:tutor_usage'] = 'Analíticas de utilização do tutor';
$string['privacyfailure_body_abandoned'] = 'Uma eliminação em fila dos dados de {$a->component} na Dixeo relativos a {$a->user} falhou na última tentativa e não será repetida. Corrija a ligação ou a chave da API Dixeo e volte a executar o pedido de eliminação de dados.';
$string['privacyfailure_body_nokey'] = 'O pedido de privacidade de {$a->component} relativo a {$a->user} não pôde ser concluído: foram enviados dados para a API Dixeo a partir deste site, mas a chave da API Dixeo já não está configurada. Reponha a chave e volte a executar o pedido. As eliminações em fila são repetidas automaticamente.';
$string['privacyfailure_body_unreachable'] = 'O pedido de privacidade de {$a->component} relativo a {$a->user} não pôde ser concluído: a API Dixeo estava inacessível. Volte a executar o pedido assim que a API estiver restabelecida.';
$string['privacyfailure_everyone'] = 'todos os utilizadores';
$string['privacyfailure_subject'] = 'Pedido de privacidade Dixeo não concluído';
$string['recent_transactions'] = 'Histórico de transações';
$string['settings_badge_customised'] = 'Personalizada';
$string['settings_badge_dixeo'] = 'Predefinição Dixeo';
$string['settings_badge_site'] = 'Predefinição do site';
$string['settings_button'] = 'Definições';
$string['settings_category'] = 'Dixeo';
$string['settings_category_designer'] = 'Designer de cursos';
$string['settings_category_dixeo_core'] = 'Dixeo';
$string['settings_category_dixeo_designer'] = 'Designer de Cursos';
$string['settings_category_dixeo_tutor'] = 'Tutor estudantil';
$string['settings_category_filesync'] = 'Sincronização de ficheiros';
$string['settings_category_imagegeneration'] = 'Geração de imagens';
$string['settings_category_tutor'] = 'Tutor';
$string['settings_column_activity'] = 'Trabalho';
$string['settings_column_course'] = 'Curso';
$string['settings_column_dixeo'] = 'Dixeo';
$string['settings_column_setting'] = 'Definição';
$string['settings_column_site'] = 'Predefinição do site';
$string['settings_group_feature'] = 'Funcionalidade';
$string['settings_group_plugin'] = 'Plugin';
$string['settings_grouping'] = 'Agrupar por';
$string['settings_modal_advanced'] = 'Avançado';
$string['settings_modal_all_features'] = 'Todas as funcionalidades';
$string['settings_modal_all_plugins'] = 'Todos os plugins';
$string['settings_modal_breadcrumb'] = 'Site / Dixeo / Curso: {$a}';
$string['settings_modal_breadcrumb_activity'] = 'Site / Dixeo / Curso: {$a->course} / Trabalho: {$a->activity}';
$string['settings_modal_categories'] = 'Categorias';
$string['settings_modal_count'] = '{$a} definições';
$string['settings_modal_customised'] = 'Apenas personalizadas';
$string['settings_modal_empty'] = 'Limpe a pesquisa, desative Apenas personalizadas ou escolha outra área.';
$string['settings_modal_error'] = 'Não foi possível carregar as definições do Dixeo.';
$string['settings_modal_loading'] = 'A carregar definições';
$string['settings_modal_preferences'] = 'As minhas preferências';
$string['settings_modal_save_course'] = 'Guarde o curso antes de carregar as definições do Dixeo.';
$string['settings_modal_save_error'] = 'Não foi possível guardar as definições do Dixeo.';
$string['settings_modal_saving'] = 'A guardar as alterações...';
$string['settings_modal_search'] = 'Pesquisar definições';
$string['settings_modal_search_placeholder'] = 'Pesquisar por nome, chave ou plugin';
$string['settings_modal_status'] = 'Estado';
$string['settings_modal_title'] = 'Definições Dixeo';
$string['settings_modal_unsaved_close'] = 'Fechar sem guardar';
$string['settings_modal_unsaved_confirm'] = 'Fechar sem guardar estas alterações?';
$string['settings_modal_unsaved_count'] = '{$a} alterações por guardar';
$string['settings_modal_unsaved_none'] = 'Sem alterações por guardar';
$string['settings_modal_unsaved_title'] = 'Alterações por guardar';
$string['settings_number_range'] = 'Introduza um número inteiro entre {$a->min} e {$a->max}.';
$string['settings_readonly'] = 'Esta definição não pode ser alterada';
$string['settings_revert'] = 'Reverter as alterações de {$a}';
$string['settings_value_empty'] = 'vazio';
$string['settings_value_off'] = 'Desligado';
$string['settings_value_on'] = 'Ligado';
$string['sitesettings_conn_https'] = 'O URL tem de começar por https://';
$string['sitesettings_conn_intro'] = 'Obtenha o URL e a chave API no painel do Dixeo.';
$string['sitesettings_conn_key'] = 'Chave API';
$string['sitesettings_conn_namespace'] = 'Espaço de nomes';
$string['sitesettings_conn_namespace_hint'] = 'Deixe «default», a menos que vários sites Moodle partilhem esta chave API. Nesse caso, dê a cada site o seu, por exemplo «production» ou «staging».';
$string['sitesettings_conn_nokey'] = 'Introduza a sua chave API.';
$string['sitesettings_conn_ok'] = 'Ligado';
$string['sitesettings_conn_ok_credits'] = '{$a} créditos restantes';
$string['sitesettings_conn_optional'] = '(opcional)';
$string['sitesettings_conn_rejected'] = 'O Dixeo não aceitou esta chave.';
$string['sitesettings_conn_rejected_desc'] = 'Verifique a chave e tente novamente.';
$string['sitesettings_conn_testsave'] = 'Testar e guardar';
$string['sitesettings_conn_title'] = 'Ligar ao Dixeo';
$string['sitesettings_conn_unreachable'] = 'O Dixeo não respondeu neste URL.';
$string['sitesettings_conn_unreachable_desc'] = 'Verifique o URL e tente novamente.';
$string['sitesettings_conn_url'] = 'URL do Dixeo';
$string['sitesettings_conn_url_hint'] = 'Tem de começar por https://';
$string['sitesettings_conn_warning'] = '<strong>Alterar a ligação move este site para um espaço separado no Dixeo.</strong> Ao testar e guardar:';
$string['sitesettings_conn_warning_file'] = 'Os ficheiros do curso que os sincroniza são enviados novamente. O tutor e os geradores não podem usar esses ficheiros até o envio terminar.';
$string['sitesettings_conn_warning_files'] = 'Os ficheiros dos {$a} cursos que os sincronizam são enviados novamente. O tutor e os geradores não podem usar esses ficheiros até o envio terminar.';
$string['sitesettings_conn_warning_kept'] = 'Tudo o que está guardado em «{$a}» permanece no Dixeo, mas este site deixa de lhe poder aceder.';
$string['sitesettings_conn_warning_tutor'] = 'As conversas dos estudantes com o tutor em «{$a}» deixam de ser mostradas.';
$string['sitesettings_connect'] = 'Ligar';
$string['sitesettings_connected'] = 'Ligado';
$string['sitesettings_connectfirst'] = 'Ligue-se primeiro ao Dixeo.';
$string['sitesettings_credits'] = 'Créditos restantes';
$string['sitesettings_creditsunavailable'] = 'Indisponível';
$string['sitesettings_discard'] = 'Descartar';
$string['sitesettings_features'] = 'Funcionalidades do Dixeo';
$string['sitesettings_features_desc'] = 'Desativado interrompe todas as funcionalidades do Dixeo no site.';
$string['sitesettings_global'] = 'Definições globais';
$string['sitesettings_global_desc'] = 'Aplicam-se a todos os cursos onde o Dixeo está ativado.';
$string['sitesettings_global_filesync'] = 'Sincronização de ficheiros';
$string['sitesettings_global_image_content'] = 'Imagens do conteúdo';
$string['sitesettings_global_image_content_desc'] = 'Imagens dentro de páginas, livros e outras atividades.';
$string['sitesettings_global_image_course'] = 'Imagem do curso';
$string['sitesettings_global_image_course_desc'] = 'A imagem mostrada no cartão do curso.';
$string['sitesettings_global_image_generate'] = 'Gerar';
$string['sitesettings_global_image_generate_edit'] = 'Gerar e editar';
$string['sitesettings_global_image_none'] = 'Nenhuma';
$string['sitesettings_global_image_section'] = 'Imagens das secções';
$string['sitesettings_global_image_section_desc'] = 'Imagens mostradas no mosaico ou cartão da secção (requer um formato de curso compatível).';
$string['sitesettings_global_images'] = 'Imagens';
$string['sitesettings_global_live'] = 'Em direto';
$string['sitesettings_global_pill'] = 'Localização do indicador';
$string['sitesettings_global_pill_coursetitle'] = 'Junto ao título';
$string['sitesettings_global_pill_desc'] = 'Mostra aos professores se os ficheiros do curso estão sincronizados e abre as definições do curso.';
$string['sitesettings_global_pill_footer'] = 'No rodapé';
$string['sitesettings_global_pill_hidden'] = 'Oculto';
$string['sitesettings_global_tutor'] = 'Tutor';
$string['sitesettings_global_tutor_hide'] = 'Ocultar o tutor em';
$string['sitesettings_global_tutor_hide_add'] = 'Adicionar um tipo de atividade';
$string['sitesettings_global_tutor_hide_desc'] = 'Não mostrar o tutor nestes tipos de atividade.';
$string['sitesettings_global_tutor_opens'] = 'Onde o tutor abre';
$string['sitesettings_global_tutor_opens_desc'] = 'Numa janela pop-up ou num painel lateral.';
$string['sitesettings_global_tutor_opens_drawer'] = 'Painel lateral';
$string['sitesettings_global_tutor_opens_popup'] = 'Janela pop-up';
$string['sitesettings_heading'] = 'Dixeo';
$string['sitesettings_manage'] = 'Gerir';
$string['sitesettings_nocredits'] = 'Sem créditos';
$string['sitesettings_nocredits_desc'] = 'As funcionalidades do Dixeo estão em pausa neste site até serem adicionados créditos. Os professores apenas veem que o Dixeo está em pausa.';
$string['sitesettings_notconnected'] = 'Não ligado';
$string['sitesettings_notconnected_desc'] = 'Introduza o URL e a chave API para começar a usar o Dixeo e todas as suas funcionalidades.';
$string['sitesettings_pending_many'] = '<b>{$a} alterações</b> a aguardar gravação';
$string['sitesettings_pending_one'] = '<b>1 alteração</b> a aguardar gravação';
$string['sitesettings_viewusage'] = 'Ver o relatório de utilização de créditos';
$string['state_active'] = 'Ativo';
$string['state_frozen'] = 'Congelado';
$string['state_suspended'] = 'Suspenso';
$string['task_aggregate_tutor_usage'] = 'Gerar as estatísticas de utilização do tutor Dixeo';
$string['task_cleanup_image_jobs'] = 'Limpar registos de tarefas de imagem Dixeo';
$string['task_cleanup_settings'] = 'Limpar as definições do Dixeo armazenadas';
$string['task_erase_tutor_conversations'] = 'Eliminar as conversas do tutor na Dixeo';
$string['task_poll_image'] = 'Consultar tarefa de imagem Dixeo';
$string['task_poll_image_generation'] = 'Consultar a tarefa de geração de imagens Dixeo';
$string['task_process_file_sync'] = 'Processar sincronização de ficheiros Dixeo';
$string['task_process_remote_file_deletion'] = 'Repetir eliminação remota de ficheiros Dixeo';
$string['task_sync_credit_usage'] = 'Sincronizar a utilização de créditos Dixeo';
$string['teach_lesson_default_title'] = 'Lição personalizada';
$string['teach_lesson_error_invalid_result'] = 'Resultado do trabalho inválido.';
$string['teach_lesson_error_job_not_completed'] = 'O trabalho não está concluído. Estado: {$a->status}';
$string['teach_lesson_error_no_content'] = 'Sem conteúdo no resultado do trabalho.';
$string['teach_lesson_error_wrong_module_type'] = 'O trabalho não é uma geração de página.';
$string['teach_lesson_instructions'] = 'Gere uma lição de módulo Page personalizada para {$a->scopedescription}.

O aluno perguntou:
"{$a->learnerrequest}"

REQUISITOS OBRIGATÓRIOS — DEVE segui-los exatamente:
1. TIPO DE MÓDULO: Produza um módulo Page com um nome claro e descritivo, um breve resumo introdutório (intro) e conteúdo principal rico (content).
2. ESTRUTURA: Organize a lição com títulos claros e secções lógicas. Use exemplos quando útil.
3. PEDIDO DO ALUNO: Responda diretamente ao pedido do aluno — aprofunde o assunto ou explique-o em termos mais simples como pediu.
4. ALINHAMENTO: Baseie a lição no contexto do curso fornecido. Não invente factos que contradigam o material de origem.
5. APENAS TEXTO: Produza apenas texto. Não inclua imagens, ilustrações, tags <img> nem marcadores [img-gen ...]. As lições personalizadas não processam marcadores de imagem.

Antes de terminar, verifique se o campo content é substantivo, apenas texto, e responde diretamente ao pedido do aluno.';
$string['total_used'] = 'Total utilizado';
$string['tutor_usage_duration_days'] = '{$a->days}d {$a->hours}h {$a->minutes}m';
$string['tutor_usage_duration_hours'] = '{$a->hours}h {$a->minutes}m';
$string['tutor_usage_duration_minutes'] = '{$a} min';
$string['tutor_usage_duration_seconds'] = '{$a}s';
$string['tutor_usage_mode_guide'] = 'Guide';
$string['tutor_usage_mode_normal'] = 'Standard';
$string['tutor_usage_mode_quiz'] = 'Quiz';
$string['tutor_usage_mode_teach'] = 'Teach';
$string['tutor_usage_report_breadcrumb'] = 'Navegação do relatório';
$string['tutor_usage_report_cell_tooltip_adoption'] = '{$a->active} de {$a->total} utilizadores';
$string['tutor_usage_report_change_since_month'] = 'desde o mês passado';
$string['tutor_usage_report_change_since_week'] = 'desde a semana passada';
$string['tutor_usage_report_column_guide'] = 'Guide';
$string['tutor_usage_report_column_lastactive'] = 'Última atividade';
$string['tutor_usage_report_column_messages'] = 'Mensagens';
$string['tutor_usage_report_column_moduletype'] = 'Tipo de atividade';
$string['tutor_usage_report_column_name'] = 'Nome';
$string['tutor_usage_report_column_quiz'] = 'Quiz';
$string['tutor_usage_report_column_standard'] = 'Standard';
$string['tutor_usage_report_column_teach'] = 'Teach';
$string['tutor_usage_report_course_page'] = 'Página do curso';
$string['tutor_usage_report_filter_roles'] = 'Utilizadores';
$string['tutor_usage_report_heatmap'] = 'Mapa de calor de atividade';
$string['tutor_usage_report_heatmap_info'] = 'Número total de mensagens enviadas em cada intervalo de três horas, por dia da semana.';
$string['tutor_usage_report_kpi_adoption'] = 'Adoção';
$string['tutor_usage_report_kpi_adoption_info'] = 'Proporção de utilizadores do âmbito que usaram o tutor pelo menos uma vez durante o período.';
$string['tutor_usage_report_kpi_adoption_secondary'] = '{$a->active} ativos / {$a->inactive} inativos / {$a->total} total';
$string['tutor_usage_report_kpi_duration'] = 'Duração';
$string['tutor_usage_report_kpi_duration_info'] = 'Tempo total gasto a interagir com o tutor durante o período.';
$string['tutor_usage_report_kpi_duration_secondary'] = 'Mediana {$a->median} / Média {$a->average}';
$string['tutor_usage_report_kpi_engagement'] = 'Envolvimento';
$string['tutor_usage_report_kpi_engagement_info'] = 'O total do número de dias em que os utilizadores interagiram com o tutor durante o período';
$string['tutor_usage_report_kpi_engagement_info_user'] = 'Número de dias distintos em que este utilizador usou o tutor durante o período.';
$string['tutor_usage_report_kpi_engagement_secondary'] = 'Última atividade: {$a}';
$string['tutor_usage_report_kpi_engagement_secondary_aggregate'] = 'Mediana {$a->median} / Média {$a->average} dias ativos por utilizador ativo';
$string['tutor_usage_report_kpi_engagement_value'] = '{$a} dias';
$string['tutor_usage_report_kpi_messages'] = 'Mensagens';
$string['tutor_usage_report_kpi_messages_info'] = 'Número total de mensagens enviadas ao tutor durante o período.';
$string['tutor_usage_report_kpi_messages_secondary'] = 'Mediana {$a->median} / Média {$a->average}';
$string['tutor_usage_report_kpi_mode_desc_lesson'] = 'lições criadas';
$string['tutor_usage_report_kpi_mode_desc_messages'] = 'mensagens enviadas';
$string['tutor_usage_report_kpi_mode_desc_quiz'] = 'questionários enviados';
$string['tutor_usage_report_kpi_mode_info_guide'] = 'Mensagens enviadas no modo Guia, em que o tutor conduz o aluno à resposta em vez de a dar.';
$string['tutor_usage_report_kpi_mode_info_normal'] = 'Mensagens enviadas no modo Padrão, em que o tutor responde diretamente às perguntas.';
$string['tutor_usage_report_kpi_mode_info_quiz'] = 'Mensagens enviadas no modo Teste, os resultados do teste são enviados ao tutor para análise.';
$string['tutor_usage_report_kpi_mode_info_teach'] = 'Mensagens enviadas no modo Ensinar, as lições geradas passam a fazer parte da conversa.';
$string['tutor_usage_report_kpi_mode_secondary_quiz'] = 'Questionários criados: {$a}';
$string['tutor_usage_report_kpi_sessions'] = 'Sessões';
$string['tutor_usage_report_kpi_sessions_info'] = 'Número de sessões com o tutor. Uma sessão começa na primeira mensagem e fecha após {$a} sem uma nova.';
$string['tutor_usage_report_kpi_sessions_secondary'] = 'Mediana {$a->median} / Média {$a->average}';
$string['tutor_usage_report_level_site'] = 'Todos os cursos';
$string['tutor_usage_report_nav'] = 'Utilização do tutor Dixeo';
$string['tutor_usage_report_next_period'] = 'Período seguinte';
$string['tutor_usage_report_no_courses'] = 'Nenhum curso tem atividade do tutor neste período.';
$string['tutor_usage_report_no_rows'] = 'Não foram encontrados registos de utilização do tutor para o período e filtros selecionados.';
$string['tutor_usage_report_performance'] = 'Desempenho';
$string['tutor_usage_report_performance_activities'] = 'Atividades avaliadas';
$string['tutor_usage_report_performance_axis_grade'] = 'Nota (%)';
$string['tutor_usage_report_performance_axis_usage'] = 'Mensagens (todo o tempo)';
$string['tutor_usage_report_performance_column_average'] = 'Nota média';
$string['tutor_usage_report_performance_column_user_vs_average'] = 'Utilizador / média';
$string['tutor_usage_report_performance_course_total'] = 'Total do curso';
$string['tutor_usage_report_performance_mean_grade'] = 'Nota média';
$string['tutor_usage_report_performance_mean_usage'] = 'Utilização média';
$string['tutor_usage_report_performance_na'] = '—';
$string['tutor_usage_report_performance_scatter'] = 'Utilização vs nota';
$string['tutor_usage_report_performance_scatter_empty'] = 'Ainda não há estudantes avaliados para mostrar.';
$string['tutor_usage_report_performance_user_vs_average'] = '{$a->user} / {$a->average}';
$string['tutor_usage_report_period'] = 'Período';
$string['tutor_usage_report_prev_period'] = 'Período anterior';
$string['tutor_usage_report_range_too_long'] = 'Os intervalos de datas personalizados não podem exceder seis meses.';
$string['tutor_usage_report_rolescope_all'] = 'Todos';
$string['tutor_usage_report_rolescope_students'] = 'Estudantes';
$string['tutor_usage_report_rolescope_teachers'] = 'Professores';
$string['tutor_usage_report_stacked_bar'] = 'Mensagens por modo ao longo do tempo';
$string['tutor_usage_report_summary'] = 'Resumo';
$string['tutor_usage_report_synthesis_button'] = 'Gerar a síntese';
$string['tutor_usage_report_synthesis_coverage'] = '{$a->students} / {$a->enrolled} estudantes inscritos usaram o tutor';
$string['tutor_usage_report_synthesis_coverage_low'] = 'Menos de metade dos estudantes inscritos usou o tutor, por isso a síntese pode não representar o grupo.';
$string['tutor_usage_report_synthesis_coverage_students'] = '{$a} estudantes usaram o tutor';
$string['tutor_usage_report_synthesis_failed'] = 'Não foi possível gerar a síntese.';
$string['tutor_usage_report_synthesis_generate_period'] = 'Gerar para este período';
$string['tutor_usage_report_synthesis_generating'] = 'A gerar a síntese…';
$string['tutor_usage_report_synthesis_intro'] = 'Gere uma síntese do que os estudantes perguntaram ao tutor durante o período do relatório.';
$string['tutor_usage_report_synthesis_messages'] = '{$a} mensagens de estudantes no período';
$string['tutor_usage_report_synthesis_nostudent'] = 'Nenhum estudante usou o tutor no período abrangido.';
$string['tutor_usage_report_synthesis_pending_other'] = 'Está a ser gerada uma síntese para o período de {$a->from} a {$a->to}.';
$string['tutor_usage_report_synthesis_stale'] = 'Esta síntese abrange de {$a->from} a {$a->to}.';
$string['tutor_usage_report_synthesis_title'] = 'Síntese das conversas dos estudantes';
$string['tutor_usage_report_synthesis_toofew'] = 'Poucos estudantes usaram o tutor no período abrangido para uma síntese anónima. Escolha um período mais longo.';
$string['tutor_usage_report_synthesis_truncated'] = 'A síntese leu uma amostra das trocas mais recentes de cada estudante.';
$string['tutor_usage_report_synthesis_unchanged'] = 'Não há mensagens novas desde a última síntese.';
$string['tutor_usage_report_synthesis_update'] = 'Atualizar';
$string['tutor_usage_report_table_courses'] = 'Cursos';
$string['tutor_usage_report_table_modules'] = 'Atividades';
$string['tutor_usage_report_table_users'] = 'Utilizadores';
$string['tutor_usage_report_timezone_note'] = 'As datas e horas usam o fuso horário do site ({$a}).';
$string['tutor_usage_report_view_custom'] = 'Intervalo personalizado';
$string['tutor_usage_report_view_month'] = 'Mês';
$string['tutor_usage_report_view_week'] = 'Semana';
$string['type'] = 'Tipo';
$string['view_credit_report'] = 'Ver relatório de utilização de créditos';
$string['viewtutorusage'] = 'Ver relatório de utilização do tutor nos cursos';
$string['viewtutorusage_desc'] = 'Permite ver analíticas de utilização do tutor e detalhe por utilizador nos cursos onde esta permissão está atribuída. Relatórios e exportações incluem nomes de utilizadores.';
$string['viewtutorusagesite'] = 'Ver relatório de utilização do tutor em todo o site';
$string['viewtutorusagesite_desc'] = 'Permite analíticas de utilização do tutor em todos os cursos, incluindo exportações com nomes de utilizadores e cursos. Atribuir apenas a funções de confiança.';
$string['viewusage_desc'] = 'Concede acesso à visão geral, ao relatório detalhado e às exportações de utilização de créditos em todo o site. O relatório inclui nomes de utilizadores e cursos. Atribua apenas a funções de confiança; os gestores recebem-no por predefinição. Utilizadores com local/dixeo:manage também podem abrir o relatório.';
