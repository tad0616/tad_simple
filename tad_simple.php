<?php
/*
You may not change or alter any portion of this comment or credits
of supporting developers from this source code or any supporting source code
which is considered copyrighted (c) material of the original comment or credit authors.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

xoops_load('gui', 'system');
// use XoopsModules\Tadtools\ScrollTable;
use XoopsModules\Tadtools\Utility;

if (!class_exists('XoopsModules\Tadtools\Utility')) {
    include XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}

if (!function_exists('tad_simple_safe_constants')) {
    // 預先補定義檔案中缺少的語系常數，避免 Undefined constant 嚴重錯誤
    function tad_simple_safe_constants($file)
    {
        if (!is_file($file)) {
            return;
        }
        if (preg_match_all('/(?<![\w\'"])(_[A-Z][A-Z0-9]*(?:_[A-Z0-9]+)+)(?![\w\'"(])/', (string) file_get_contents($file), $matches)) {
            foreach (array_unique($matches[1]) as $const) {
                if (!defined($const)) {
                    define($const, $const);
                }
            }
        }
    }
}

if (!function_exists('tad_simple_safe_module_info')) {
    // 讀取模組 xoops_version.php（$module->getInfo()）前呼叫，避免模組缺少語系常數時整個後台無法進入
    function tad_simple_safe_module_info($dirname)
    {
        global $xoopsConfig;

        $dirname = basename((string) $dirname);
        if ('' === $dirname) {
            return;
        }
        $mod_path = XOOPS_ROOT_PATH . "/modules/{$dirname}";

        // 先依核心 XoopsModule::loadInfo() 相同順序載入 modinfo 語系，
        // 讓有翻譯的常數保留原值，之後核心的 include_once 也不會重複載入
        $lang_file = "{$mod_path}/language/{$xoopsConfig['language']}/modinfo.php";
        if (!is_file($lang_file)) {
            $lang_file = "{$mod_path}/language/english/modinfo.php";
        }
        if (is_file($lang_file)) {
            include_once $lang_file;
        }

        // 仍未定義的常數才補上（以常數名稱當作顯示文字）
        tad_simple_safe_constants("{$mod_path}/xoops_version.php");
    }
}

class TadSimpleGui extends XoopsSystemGui
{
    public function __construct()
    {
        $_SESSION['xoops_version'] = Utility::get_version('xoops');
    }

    public function header()
    {
        parent::header();

        // XOOPS 2.7 建立佈景時會把 $xoopsConfig['theme_set'] 改成後台佈景，改從設定快取取得資料庫原值
        $sys_config        = xoops_getHandler('config')->getConfigsByCat(XOOPS_CONF);
        $theme_name        = $sys_config['theme_set'];
        $theme_set_allowed = (array) $sys_config['theme_set_allowed'];

        global $xoopsConfig, $xoopsUser, $xoopsModule, $xoTheme, $xoopsDB;
        $tpl = &$this->template;

        xoops_loadLanguage('admin/preferences', 'system');
        // $ScrollTable = new ScrollTable();
        // $ScrollTable_js = $ScrollTable->render('#modules_table', 1, 1, 500, 12);
        // $tpl->assign('ScrollTable_js', $ScrollTable_js);

        //檢查舊樣板
        $clean_templates = false;
        $dir             = XOOPS_ROOT_PATH . "/themes/{$theme_name}/modules/";
        if (is_dir($dir)) {
            if ($dh = opendir($dir)) {
                while (($file = readdir($dh)) !== false) {
                    if (substr($file, 0, 1) == '.' or $file == 'system' or $file == 'pm' or $file == 'profile') {
                        continue;
                    }
                    if (is_dir($dir . $file)) {
                        $clean_templates = true;
                    } else {
                        continue;
                    }
                }
                closedir($dh);
            }
        }
        if (!isset($_SESSION['bootstrap'])) {
            Utility::get_bootstrap();
        }
        $tpl->assign('bootstrap', $_SESSION['bootstrap']);
        $tpl->assign('clean_templates', $clean_templates);
        // tools.php 的所有操作都要帶這個 Token
        $tpl->assign('tad_simple_token', $GLOBALS['xoopsSecurity']->createToken());
        $tpl->assign('debug', $xoopsConfig['debug_mode']);
        $tpl->assign('theme_fromfile', $xoopsConfig['theme_fromfile']);

        $tpl->assign('theme_set', $theme_name);
        $tpl->assign('theme_in_allowed', in_array($theme_name, $theme_set_allowed));

        $sql               = "select conf_value from " . $xoopsDB->prefix("config") . " where conf_name='auth_method'";
        $result            = $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        list($auth_method) = $xoopsDB->fetchRow($result);
        $tpl->assign('auth_method', $auth_method);

        $sql               = "select mid from " . $xoopsDB->prefix("modules") . " where dirname='tad_adm'";
        $result            = $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        list($tad_adm_mid) = $xoopsDB->fetchRow($result);
        $tpl->assign('tad_adm_mid', $tad_adm_mid);
        $sql                    = "select gperm_id from " . $xoopsDB->prefix("group_permission") . " where gperm_itemid='$tad_adm_mid' and gperm_groupid='3' and gperm_modid='1' and gperm_name='module_read'";
        $result                 = $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        list($tad_adm_gperm_id) = $xoopsDB->fetchRow($result);
        $tpl->assign('tad_adm_gperm_id', $tad_adm_gperm_id);

        $dirname   = XOOPS_VAR_PATH . "/caches/smarty_compile/";
        $filecount = 0;
        if (is_dir($dirname)) {
            foreach (new DirectoryIterator($dirname) as $fileInfo) {
                if ($fileInfo->isFile() && $fileInfo->getExtension() === 'php') {
                    $filecount++;
                }
            }
        }
        $tpl->assign('filecount', $filecount);

        $clean_mode = 0;
        if (\Xmf\Request::getString('tad_adm_tpl', '', 'REQUEST') === 'clean') {
            $clean_mode = 1;
        }
        $tpl->assign('clean_mode', $clean_mode);

        $xoTheme->addScript('browse.php?Frameworks/jquery/jquery.js');

        $xoTheme->addStylesheet(XOOPS_URL . "/modules/tadtools/jquery/themes/base/jquery.ui.all.css");
        $xoTheme->addScript(XOOPS_URL . "/modules/tadtools/jquery/ui/jquery-ui.js");
        $xoTheme->addScript(XOOPS_URL . "/modules/tadtools/jquery/jquery.ui.touch-punch.min.js");

        // $xoTheme->addScript(XOOPS_ADMINTHEME_URL . '/tad_simple/js/styleswitch.js');
        // $xoTheme->addScript(XOOPS_ADMINTHEME_URL . '/tad_simple/js/formenu.js');

        $xoTheme->addScript('modules/tadtools/bootstrap5/js/bootstrap.bundle.min.js');
        $xoTheme->addStylesheet(XOOPS_URL . "/modules/tadtools/bootstrap5-editable/css/bootstrap-editable.css");
        $xoTheme->addScript(XOOPS_URL . "/modules/tadtools/bootstrap5-editable/js/bootstrap-editable.js");

        $xoTheme->addStylesheet(XOOPS_URL . "/modules/tadtools/Easy-Responsive-Tabs/css/easy-responsive-tabs.css");
        $xoTheme->addScript(XOOPS_URL . "/modules/tadtools/Easy-Responsive-Tabs/js/easyResponsiveTabs.js");

        $xoTheme->addStylesheet(XOOPS_URL . "/modules/tadtools/colorbox/colorbox.css");
        $xoTheme->addScript(XOOPS_URL . "/modules/tadtools/colorbox/jquery.colorbox.js");

        $xoTheme->addStylesheet('modules/tadtools/css/fonts.css');
        $xoTheme->addStylesheet(XOOPS_ADMINTHEME_URL . '/tad_simple/css/style.css');
        $xoTheme->addStylesheet(XOOPS_URL . '/modules/tadtools/css/vtb.css');

        $xoTheme->addStylesheet('modules/tadtools/css/fontawesome6/css/all.min.css');

        $tpl->assign('lang_cp', _CPHOME);
        //start system overview
        //$tpl->assign('lang_xoops_version', XOOPS_VERSION);
        $tpl->assign('lang_php_vesion', PHP_VERSION);

        $sql       = "select version()";
        $result    = $xoopsDB->queryF($sql);
        list($ver) = $xoopsDB->fetchRow($result);
        $tpl->assign('lang_mysql_version', $ver);

        $tpl->assign('lang_web_version', $_SERVER['SERVER_SOFTWARE']);

        $sql            = "select @@sql_mode";
        $result         = $xoopsDB->queryF($sql);
        list($sql_mode) = $xoopsDB->fetchRow($result);
        $tpl->assign('sql_mode', $sql_mode);
        // 在 PHP 端判斷是否含嚴格模式，避免樣板把 strpos 當修飾器（Smarty 5 不支援）
        $sql_mode_strict = false;
        foreach (['STRICT_TRANS_TABLES', 'NO_ZERO_IN_DATE', 'NO_ZERO_DATE', 'ERROR_FOR_DIVISION_BY_ZERO', 'ONLY_FULL_GROUP_BY'] as $strict_mode) {
            if (false !== strpos((string) $sql_mode, $strict_mode)) {
                $sql_mode_strict = true;
                break;
            }
        }
        $tpl->assign('sql_mode_strict', $sql_mode_strict);

        $tpl->assign('lang_server_api', PHP_SAPI);
        $tpl->assign('lang_os_name', PHP_OS);
        $tpl->assign('post_max_size', ini_get('post_max_size'));
        $tpl->assign('max_input_time', ini_get('max_input_time'));
        $tpl->assign('output_buffering', ini_get('output_buffering'));
        $tpl->assign('max_execution_time', ini_get('max_execution_time'));
        $tpl->assign('memory_limit', ini_get('memory_limit'));
        $tpl->assign('file_uploads', ini_get('file_uploads') ? 'On' : 'Off');
        $tpl->assign('upload_max_filesize', ini_get('upload_max_filesize'));
        $tpl->assign('xoops_sitename', $xoopsConfig['sitename']);
        $tpl->assign('server_ip', $_SERVER['SERVER_ADDR']);
        $tpl->assign('remote_ip', $_SERVER['REMOTE_ADDR']);
        $forwarded_ip = isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : '';
        $tpl->assign('forwarded_ip', $forwarded_ip);
        $version_file = __DIR__ . '/version.txt';
        $tpl->assign('tad_simple_version', is_file($version_file) ? trim((string) file_get_contents($version_file)) : '');

        //add SYSTEM  Menu items
        include __DIR__ . '/menu.php';
        if (empty($xoopsModule) || 'system' === $xoopsModule->getVar('dirname', 'n')) {
            $modpath = XOOPS_URL . '/admin.php';
            $modname = _TAD_SIMPLE_SYSOPTIONS;
            $modid   = 1;
            $moddir  = 'system';

            $mod_options = isset($adminmenu) ? $adminmenu : [];
            foreach (array_keys($mod_options) as $item) {
                $mod_options[$item]['link'] = empty($mod_options[$item]['absolute']) ? XOOPS_URL . '/modules/' . $moddir . '/' . $mod_options[$item]['link'] : $mod_options[$item]['link'];
                // echo "<div>{$mod_options[$item]['icon']}</div>";
                $mod_options[$item]['icon'] = empty($mod_options[$item]['icon']) ? '' : XOOPS_ADMINTHEME_URL . '/tad_simple/' . $mod_options[$item]['icon'];
                unset($mod_options[$item]['icon_small']);
            }
        } else {
            $moddir  = $xoopsModule->getVar('dirname', 'n');
            $modpath = XOOPS_URL . '/modules/' . $moddir . '/admin/';
            $modname = $xoopsModule->getVar('name');
            $modid   = $xoopsModule->getVar('mid');

            $mod_options = $xoopsModule->getAdminMenu();
            foreach (array_keys($mod_options) as $item) {
                $mod_options[$item]['link'] = empty($mod_options[$item]['absolute']) ? XOOPS_URL . "/modules/{$moddir}/" . $mod_options[$item]['link'] : $mod_options[$item]['link'];

                //mb for direct URL access to icons in modules Admin
                $mod_options[$item]['icon'] = empty($mod_options[$item]['icon']) ? '' : (filter_var($mod_options[$item]['icon'], FILTER_VALIDATE_URL) ? $mod_options[$item]['icon'] : (XOOPS_URL . "/modules/{$moddir}/" . $mod_options[$item]['icon']));
            }
        }

        $tpl->assign('mod_options', $mod_options);
        $tpl->assign('modpath', $modpath);
        $tpl->assign('modname', $modname);
        $tpl->assign('modid', $modid);
        $tpl->assign('moddir', $moddir);
        $tpl->assign('XOOPS_DB_HOST', XOOPS_DB_HOST);
        $tpl->assign('XOOPS_DB_NAME', XOOPS_DB_NAME);

        // add MODULES  Menu items
        $module_handler = xoops_getHandler('module');
        $criteria       = new CriteriaCompo();
        $criteria->setOrder('weight');
        // $criteria->add(new Criteria('hasadmin', 1));
        // $criteria->add(new Criteria('isactive', 1));
        $criteria->setSort('mid');
        $mods = $module_handler->getObjects($criteria);

        $moduleperm_handler = xoops_getHandler('groupperm');

        if (is_object($xoopsModule) || '' !== \Xmf\Request::getString('xoopsorgnews', '', 'GET')) {
            if (is_object($xoopsModule)) {
                tad_simple_safe_module_info($xoopsModule->getVar('dirname', 'n'));
            }
            if (is_object($xoopsModule) && file_exists($file = XOOPS_ROOT_PATH . '/modules/' . $xoopsModule->getVar('dirname') . '/' . $xoopsModule->getInfo('adminmenu'))) {
                tad_simple_safe_constants($file);
                include $file;
            }

            return null;
        }

        foreach ($mods as $mod) {
            $sadmin = $moduleperm_handler->checkRight('module_admin', $mod->getVar('mid'), $xoopsUser->getGroups());
            if ($sadmin) {
                $rtn     = [];
                $dirname = basename((string) $mod->getVar('dirname', 'n'));
                // 模組目錄已被刪除、只剩資料庫紀錄時，不呼叫 getInfo()（會輸出錯誤訊息），
                // 改用資料庫的值組出基本資訊，讓後台仍可顯示並反安裝
                $rtn['missing'] = !is_file(XOOPS_ROOT_PATH . "/modules/{$dirname}/xoops_version.php");
                if ($rtn['missing']) {
                    $info = [
                        'dirname'  => $dirname,
                        'name'     => (string) $mod->getVar('name', 'n'),
                        'version'  => $mod->getVar('version'),
                        'hasMain'  => 0,
                        'hasAdmin' => 0,
                    ];
                } else {
                    tad_simple_safe_module_info($dirname);
                    $info = $mod->getInfo();
                }
                $rtn['mid']         = $mod->getVar('mid');
                $rtn['hasmain']     = $mod->getVar('hasmain');
                $rtn['isactive']    = $mod->getVar('isactive');
                $rtn['version_int'] = Utility::get_version($info['dirname'], $mod->getVar('version'));
                $rtn['version']     = $_SESSION['xoops_version'] >= 20511 ? $mod->getVar('version') : round($mod->getVar('version') / 100, 2);
                $rtn['weight']      = $mod->getVar('weight');
                if (!empty($info['adminindex'])) {
                    $rtn['link'] = XOOPS_URL . "/modules/{$info['dirname']}/{$info['adminindex']}";
                } else {
                    $rtn['link'] = XOOPS_URL . '/modules/system/admin.php?fct=preferences&amp;op=showmod&amp;mod=' . $mod->getVar('mid');
                }
                $rtn['title']       = htmlspecialchars($info['name'], ENT_QUOTES);
                // getVar() 預設已跳脫，取原值再跳脫一次，避免 & 等字元被重複編碼
                $rtn['name']        = htmlspecialchars((string) $mod->getVar('name', 'n'), ENT_QUOTES);
                $rtn['description'] = $info['description'] ?? '';
                $rtn['absolute']    = 1;
                if (isset($info['icon_big'])) {
                    $rtn['icon'] = XOOPS_URL . "/modules/{$info['dirname']}/{$info['icon_big']}";
                } elseif (isset($info['image'])) {
                    $rtn['icon'] = XOOPS_URL . "/modules/{$info['dirname']}/{$info['image']}";
                }
                $rtn['info']                                         = $info;
                if ($rtn['missing']) {
                    $rtn['admin_menu']     = [];
                    $rtn['interface_menu'] = [];
                    $rtn['interface_icon'] = [];
                } else {
                    $adminmenu                                           = isset($info['adminmenu']) ? $info['adminmenu'] : null;
                    $rtn['admin_menu']                                   = $this->adminmenu(XOOPS_ROOT_PATH . "/modules/{$info['dirname']}/", $adminmenu);
                    list($rtn['interface_menu'], $rtn['interface_icon']) = $this->interface_menu($info['dirname']);
                }

                if ($rtn['isactive']) {
                    if ($rtn['hasmain']) {
                        if ($rtn['weight']) {
                            $tpl->append('modules', $rtn);
                        } else {
                            $tpl->append('hide_modules', $rtn);
                        }
                    } else {
                        $tpl->append('no_menu_modules', $rtn);
                    }
                } else {
                    $tpl->append('unable_modules', $rtn);
                }
            }
        }
    }

    private function adminmenu($path, $menu)
    {
        if (!empty($menu) && file_exists($path . $menu)) {
            tad_simple_safe_constants($path . $menu);
            include $path . $menu;
            return $adminmenu;
        }
    }

    private function interface_menu($dirname)
    {
        global $xoopsConfig;
        // 模組的選單檔可能沒定義這兩個變數（或整段被註解掉）
        $interface_menu = $interface_icon = [];
        if (file_exists(XOOPS_ROOT_PATH . "/modules/$dirname/interface_menu.php")) {
            if (file_exists(XOOPS_ROOT_PATH . "/modules/{$dirname}/language/{$xoopsConfig['language']}/main.php")) {
                require_once XOOPS_ROOT_PATH . "/modules/{$dirname}/language/{$xoopsConfig['language']}/main.php";
            }
            tad_simple_safe_constants(XOOPS_ROOT_PATH . "/modules/$dirname/interface_menu.php");
            require_once XOOPS_ROOT_PATH . "/modules/$dirname/interface_menu.php";
            return [$interface_menu, $interface_icon];
        } elseif (file_exists(XOOPS_ROOT_PATH . "/modules/$dirname/interface.php")) {
            if (file_exists(XOOPS_ROOT_PATH . "/modules/{$dirname}/language/{$xoopsConfig['language']}/main.php")) {
                require_once XOOPS_ROOT_PATH . "/modules/{$dirname}/language/{$xoopsConfig['language']}/main.php";
            }

            tad_simple_safe_constants(XOOPS_ROOT_PATH . "/modules/$dirname/interface.php");
            require_once XOOPS_ROOT_PATH . "/modules/$dirname/interface.php";
            return [$interface_menu, $interface_icon];
        }

        return [$interface_menu, $interface_icon];
    }

}

$ver = Utility::get_version('xoops');
if ($ver >= 20509) {
    class XoopsGuiTad_simple extends TadSimpleGui
    {

        public static function validate()
        {

            xoops_load('XoopsFormRendererBootstrap5');
            XoopsFormRenderer::getInstance()->set(new XoopsFormRendererBootstrap5());

            return true;
        }
    }
} else {
    class XoopsGuiTad_simple extends TadSimpleGui
    {
        public static function validate()
        {
            return true;
        }
    }
}
