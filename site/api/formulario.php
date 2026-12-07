<?php
/**
 * Recebe os formulários do Elementor (newsletter do rodapé e Fale Conosco) no site estático.
 * Substitui o /wp-admin/admin-ajax.php do WordPress e responde no mesmo formato JSON
 * que o JavaScript do Elementor Pro espera: {"success": bool, "data": {"message": "...", "data": {}, "errors": {...}}}
 *
 * Configure o destinatário em api/config.php (copie de config.exemplo.php).
 */

header( 'Content-Type: application/json; charset=utf-8' );
header( 'X-Robots-Tag: noindex' );

function responder( $ok, $mensagem, $erros = array(), $status = 200 ) {
	http_response_code( $status );
	// "data" aninhado é obrigatório: o handler do Elementor Pro lê response.data.data.popup.
	$data = array( 'message' => $mensagem, 'data' => new stdClass() );
	if ( $erros ) {
		$data['errors'] = $erros;
	}
	echo json_encode( array( 'success' => $ok, 'data' => $data ), JSON_UNESCAPED_UNICODE );
	exit;
}

if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
	responder( false, 'Método não permitido.', array(), 405 );
}

$config_file = __DIR__ . '/config.php';
$config      = file_exists( $config_file ) ? require $config_file : array();
$para        = $config['destinatario'] ?? '';
$remetente   = $config['remetente'] ?? ( 'no-reply@' . preg_replace( '/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'braziw.com.br' ) );

$campos = isset( $_POST['form_fields'] ) && is_array( $_POST['form_fields'] ) ? $_POST['form_fields'] : array();

// Anti-spam simples: campo-isca e limite por IP.
if ( ! empty( $_POST['site_url_hp'] ) ) {
	responder( true, 'Sua mensagem foi enviada com sucesso.' );
}
$ip    = $_SERVER['REMOTE_ADDR'] ?? '0';
$lock  = sys_get_temp_dir() . '/braziw-form-' . md5( $ip );
if ( file_exists( $lock ) && time() - filemtime( $lock ) < 20 ) {
	responder( false, 'Aguarde alguns segundos antes de enviar novamente.' );
}

// Validação
$erros = array();
foreach ( $campos as $nome => $valor ) {
	$campos[ $nome ] = trim( is_array( $valor ) ? implode( ', ', $valor ) : (string) $valor );
}
if ( isset( $campos['email'] ) && ! filter_var( $campos['email'], FILTER_VALIDATE_EMAIL ) ) {
	$erros['email'] = 'Informe um e-mail válido.';
}
foreach ( $campos as $nome => $valor ) {
	if ( '' === $valor ) {
		$erros[ $nome ] = 'Este campo é obrigatório.';
	}
}
if ( ! $campos ) {
	responder( false, 'Seu envio falhou por causa de um erro.' );
}
if ( $erros ) {
	responder( false, 'Seu envio falhou por causa de um erro.', $erros );
}

if ( ! $para ) {
	error_log( 'formulario.php: destinatário não configurado em api/config.php' );
	responder( false, 'Seu envio falhou por causa de um erro.' );
}

// Monta o e-mail
$rotulos = array(
	'name'          => 'Nome',
	'email'         => 'E-mail',
	'message'       => 'Mensagem',
	'field_7ec7503' => 'Telefone',
);
$pagina = strip_tags( $_POST['referer_title'] ?? '' );
$tipo   = ( count( $campos ) === 1 && isset( $campos['email'] ) ) ? 'Newsletter' : 'Contato';

$corpo = "Novo envio de formulário ({$tipo}) no site.\n\n";
foreach ( $campos as $nome => $valor ) {
	$rotulo = $rotulos[ $nome ] ?? $nome;
	$corpo .= "{$rotulo}: {$valor}\n";
}
$corpo .= "\nPágina: {$pagina}\nData: " . date( 'd/m/Y H:i' ) . "\nIP: {$ip}\n";

$assunto  = "=?UTF-8?B?" . base64_encode( "[Site Braziw] {$tipo}" . ( $pagina ? " - {$pagina}" : '' ) ) . '?=';
$headers  = "From: Site Braziw <{$remetente}>\r\n";
if ( isset( $campos['email'] ) && ! isset( $erros['email'] ) ) {
	$headers .= 'Reply-To: ' . str_replace( array( "\r", "\n" ), '', $campos['email'] ) . "\r\n";
}
$headers .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";

if ( ! @mail( $para, $assunto, $corpo, $headers, '-f' . $remetente ) ) {
	error_log( 'formulario.php: mail() falhou' );
	responder( false, 'Seu envio falhou por causa de um erro.' );
}

@touch( $lock );
responder( true, 'Sua mensagem foi enviada com sucesso.' );
