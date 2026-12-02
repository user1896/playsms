<?php
defined('_SECURE_') or die('Forbidden');

$menutab = $core_config['menutab']['my_account'];
$menu_config[$menutab][] = array(
    'index.php?app=main&inc=feature_wait_reply&op=wait_reply',
    _('Send & Wait for Reply')
);
