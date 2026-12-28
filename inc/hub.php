<?php
defined('ABSPATH') || exit;
function marsa_core_modules(){
    return array(
        'motion'=>__('Elementor motion','marsa-core'), 'library'=>__('Extended widgets','marsa-core'), 'reports'=>__('Form reports','marsa-core'),
        'crm'=>__('Lead management','marsa-core'), 'sync'=>__('Account drafts','marsa-core'), 'delivery'=>__('Outgoing webhooks','marsa-core'), 'pages'=>__('Page sections and project links','marsa-core'),
    );
}
function marsa_core_module($id){
    return !in_array($id,(array)get_option('marsa_disabled_modules',array()),true);
}
function marsa_core_hub(){
    $starter=defined('Marsa\\StarterSites\\DIRECTORY');
    $theme='marsa'===get_template();
    $checks=array(
        'WordPress'=>version_compare(get_bloginfo('version'),'6.6','>='),
        'PHP'=>version_compare(PHP_VERSION,'7.4','>='),
        'Marsa'=>$theme, 'Elementor'=>defined('ELEMENTOR_VERSION'), 'WooCommerce'=>class_exists('WooCommerce'),
        'Marsa Starter Sites'=>$starter,'HTTPS'=>is_ssl(),'mbstring'=>function_exists('mb_strlen'),'Sodium'=>function_exists('sodium_crypto_secretbox'),
        'WP-Cron'=>!(defined('DISABLE_WP_CRON') && DISABLE_WP_CRON),
    );
    $urls=array('options-general.php'=>__('Site language','marsa-core'),'plugins.php'=>__('Plugins','marsa-core'),'customize.php?autofocus[section]=title_tagline'=>__('Site logo','marsa-core'));
    if($theme)$urls+=array('customize.php?autofocus[section]=marsa_typography'=>__('Typography','marsa-core'),'customize.php?autofocus[section]=marsa_appearance'=>__('Dark mode','marsa-core'),'themes.php?page=marsa-workspace'=>__('Design system','marsa-core'));
    if($starter)$urls+=array('tools.php?page=marsa-starter-sites'=>__('Starter sites','marsa-core'),'tools.php?page=marsa-section-library'=>__('Template library','marsa-core'));
    if(marsa_core_module('crm'))$urls['edit.php?post_type=rqel_form&page=marsa-leads']=__('Leads','marsa-core');
    $urls['edit.php?post_type=rqel_form&page=marsa-data']=__('Data and privacy','marsa-core');
    ?>
    <div class="ms-hub">
        <details open><summary><?php echo esc_html(__('Getting started','marsa-core')); ?></summary>
        <p><?php echo esc_html(__('Start with a profile, then open the settings you need. Skip any step.','marsa-core')); ?></p>
        <div class="ms-jumps"><?php foreach($urls as $url=>$title): ?><a href="<?php echo esc_url(admin_url($url)); ?>"><?php echo esc_html($title); ?></a><?php endforeach; ?></div>
        <?php if(!$starter): ?><p><?php echo esc_html(__('Activate Marsa Starter Sites for import and template tools.','marsa-core')); ?></p><?php endif; ?>
        </details>
        <details><summary><?php echo esc_html(__('System checks','marsa-core')); ?></summary><ul><?php foreach($checks as $label=>$on): ?><li><?php echo esc_html($label.' · '.($on?__('Active','marsa-core'):__('Not detected','marsa-core'))); ?></li><?php endforeach; ?></ul>
        <p><?php echo esc_html(__('Elementor and WooCommerce are optional. Account drafts require HTTPS and a signed-in visitor. External cron may be active even if WP-Cron is disabled.','marsa-core')); ?></p></details>
        <details><summary><?php echo esc_html(__('Documentation and changes','marsa-core')); ?></summary>
            <p><?php echo esc_html(__('Search by keyword or filter by group. Hiding a widget keeps existing placements. Disabling a module stops its functions. Review pages before switching modules off.','marsa-core')); ?></p>
            <p><?php echo esc_html(__('Version 1.0.0 includes design widgets, store tools, form reports, leads, privacy tools and optional signed webhooks.','marsa-core')); ?></p>
        </details>
    </div>
    <?php
}
function marsa_core_group($id,$type){
    if('tools'===$type||'modules'===$type)return $type;
    if(0===strpos($id,'marsa-at-'))return 'store'===\Marsa\Atelier\family(substr($id,9))?'commerce':'studio';
    if(0===strpos($id,'marsa-lib-'))return marsa_core_library()[substr($id,10)][1]??'content';
    return 0===strpos($id,'marsa-product')?'commerce':'studio';
}
