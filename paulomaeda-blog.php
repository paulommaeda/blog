<?php
/**
 * Plugin Name:       Paulo Maeda Blog
 * Plugin URI:        https://github.com/paulommaeda/blog
 * Description:       Tema moderno, responsivo e mobile first para paulomaeda.com, com páginas Início, Blog, Sobre e Contato, formulário de contato, SEO técnico, preparo para IAs (llms.txt) e ajustes para posts automáticos (Autoblog).
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Paulo Maeda
 * Author URI:        https://paulomaeda.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       paulomaeda
 */

defined( 'ABSPATH' ) || exit;

define( 'PMB_VERSION', '1.1.0' );
define( 'PMB_FILE', __FILE__ );
define( 'PMB_DIR', plugin_dir_path( __FILE__ ) );
define( 'PMB_URL', plugin_dir_url( __FILE__ ) );
define( 'PMB_THEME', 'paulomaeda-blog' );

/*
 * O tema fica dentro do plugin (pasta /themes). Registrando o diretório,
 * ele aparece em Aparência > Temas como qualquer outro tema.
 * Se uma cópia do tema já estiver em wp-content/themes, ela é usada no lugar.
 */
if ( ! is_dir( WP_CONTENT_DIR . '/themes/' . PMB_THEME ) ) {
	register_theme_directory( PMB_DIR . 'themes' );
}

require_once PMB_DIR . 'includes/setup.php';
require_once PMB_DIR . 'includes/helpers.php';
require_once PMB_DIR . 'includes/autoblog.php';
require_once PMB_DIR . 'includes/contact.php';
require_once PMB_DIR . 'includes/seo.php';
require_once PMB_DIR . 'includes/llms.php';

register_activation_hook( __FILE__, 'pmb_activate' );
