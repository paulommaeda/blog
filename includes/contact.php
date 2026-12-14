<?php
/**
 * Formulário de contato: shortcode [pm_contato].
 * Envia por wp_mail para o e-mail definido em Personalizar > Contato
 * (ou o e-mail do administrador).
 */

defined( 'ABSPATH' ) || exit;

function pmb_contact_recipient() {
	$email = get_theme_mod( 'pm_contact_email', '' );
	return is_email( $email ) ? $email : get_option( 'admin_email' );
}

add_shortcode( 'pm_contato', 'pmb_contact_shortcode' );

function pmb_contact_shortcode() {
	$status   = isset( $_GET['contato'] ) ? sanitize_key( wp_unslash( $_GET['contato'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$messages = array(
		'ok'     => array( 'success', 'Mensagem enviada! Obrigado pelo contato, responderei em breve.' ),
		'erro'   => array( 'error', 'Não foi possível enviar sua mensagem. Tente novamente em instantes.' ),
		'campos' => array( 'error', 'Preencha nome, um e-mail válido e a mensagem.' ),
		'espera' => array( 'error', 'Você acabou de enviar uma mensagem. Aguarde um minuto para enviar outra.' ),
	);

	ob_start();
	?>
	<form id="contato" class="contact-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
		<?php if ( isset( $messages[ $status ] ) ) : ?>
			<div class="form-notice form-notice--<?php echo esc_attr( $messages[ $status ][0] ); ?>" role="status">
				<?php echo esc_html( $messages[ $status ][1] ); ?>
			</div>
		<?php endif; ?>

		<input type="hidden" name="action" value="pm_contato">
		<input type="hidden" name="redirect" value="<?php echo esc_url( get_permalink() ); ?>">
		<?php wp_nonce_field( 'pm_contato', 'pm_contato_nonce' ); ?>

		<div class="form-row">
			<div class="field">
				<label for="pm-nome">Nome</label>
				<input id="pm-nome" name="nome" type="text" autocomplete="name" required maxlength="100">
			</div>
			<div class="field">
				<label for="pm-email">E-mail</label>
				<input id="pm-email" name="email" type="email" autocomplete="email" inputmode="email" required maxlength="150">
			</div>
		</div>
		<div class="field">
			<label for="pm-assunto">Assunto <span class="optional">(opcional)</span></label>
			<input id="pm-assunto" name="assunto" type="text" maxlength="150">
		</div>
		<div class="field">
			<label for="pm-mensagem">Mensagem</label>
			<textarea id="pm-mensagem" name="mensagem" rows="6" required maxlength="5000"></textarea>
		</div>
		<div class="field field--hp" aria-hidden="true">
			<label for="pm-website">Não preencha este campo</label>
			<input id="pm-website" name="website" type="text" tabindex="-1" autocomplete="off">
		</div>
		<button type="submit" class="button">Enviar mensagem <?php echo pmb_icon( 'arrow' ); // phpcs:ignore ?></button>
	</form>
	<?php
	return ob_get_clean();
}

add_action( 'admin_post_pm_contato', 'pmb_contact_handle' );
add_action( 'admin_post_nopriv_pm_contato', 'pmb_contact_handle' );

function pmb_contact_handle() {
	$redirect = isset( $_POST['redirect'] ) ? esc_url_raw( wp_unslash( $_POST['redirect'] ) ) : home_url( '/' );
	$redirect = wp_validate_redirect( $redirect, home_url( '/' ) );

	$go = function ( $status ) use ( $redirect ) {
		wp_safe_redirect( add_query_arg( 'contato', $status, $redirect ) . '#contato' );
		exit;
	};

	if ( ! isset( $_POST['pm_contato_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pm_contato_nonce'] ) ), 'pm_contato' ) ) {
		$go( 'erro' );
	}

	// Honeypot: robôs preenchem, pessoas não. Finge sucesso.
	if ( ! empty( $_POST['website'] ) ) {
		$go( 'ok' );
	}

	$nome     = isset( $_POST['nome'] ) ? sanitize_text_field( wp_unslash( $_POST['nome'] ) ) : '';
	$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$assunto  = isset( $_POST['assunto'] ) ? sanitize_text_field( wp_unslash( $_POST['assunto'] ) ) : '';
	$mensagem = isset( $_POST['mensagem'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mensagem'] ) ) : '';

	if ( '' === $nome || ! is_email( $email ) || '' === $mensagem ) {
		$go( 'campos' );
	}

	// Limite simples: 1 envio por minuto por IP.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'pmb_contact_' . md5( $ip );
	if ( get_transient( $key ) ) {
		$go( 'espera' );
	}
	set_transient( $key, 1, MINUTE_IN_SECONDS );

	$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$subject = sprintf( '[%s] %s', $site, $assunto ? $assunto : 'Nova mensagem de ' . $nome );
	$body    = "Nome: {$nome}\nE-mail: {$email}\n\n{$mensagem}\n\n--\nEnviado pelo formulário de contato de " . home_url( '/' );
	$headers = array( 'Reply-To: ' . $nome . ' <' . $email . '>' );

	$sent = wp_mail( pmb_contact_recipient(), $subject, $body, $headers );

	$go( $sent ? 'ok' : 'erro' );
}
