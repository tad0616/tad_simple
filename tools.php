<?php
use Xmf\Request;
use XoopsModules\Tadtools\Utility;

// include_once "../../../../mainfile.php";
$cp_header = dirname(__DIR__, 4) . '/include/cp_header.php';
if (!file_exists($cp_header)) {
    $cp_header = dirname(__DIR__, 2) . '/include/cp_header.php';
}
require_once $cp_header;
$op          = Request::getString('op');
$v           = Request::getString('v');
$tad_adm_mid = Request::getInt('tad_adm_mid');

$pk       = Request::getString('pk');
$name     = Request::getString('name');
$value    = Request::getString('value');
$mid      = Request::getInt('mid');
$weight   = Request::getString('weight');
$isactive = Request::getInt('isactive');
$mids     = Request::getArray('mids');
$module   = Request::getString('module');
$modules  = Request::getArray('modules');

// 所有操作都會改變網站狀態：只接受 POST，並驗證 XOOPS Token
if ('' !== $op) {
    tad_simple_check_token($op);
}

switch ($op) {

    case "module_uninstall":
        module_uninstall($modules);
        header("location: " . XOOPS_URL . "/admin.php");
        exit;

    case "module_update":
        module_update($modules);
        header("location: " . XOOPS_URL . "/admin.php");
        exit;

    case "change_module_display":
        change_module_display($mid, $weight);
        header("location: " . XOOPS_URL . "/admin.php");
        exit;

    case "change_module_status":
        change_module_status($mid, $isactive);
        header("location: " . XOOPS_URL . "/admin.php");
        exit;

    case "sort_modules":
        // 拖曳排序是 AJAX 請求，前端收到回應後會自行重新整理，不需轉址
        sort_modules($mids);
        exit;

    case "update_module_title":
        update_module_title($pk, $value);
        header("location: " . XOOPS_URL . "/admin.php");
        exit;

    case "debug_mode":
        debug_mode($v);
        header("location: " . XOOPS_URL . "/admin.php");
        exit;

    case "clear_cache":
        clear_cache();
        header("location: " . XOOPS_URL . "/admin.php");
        exit;

    case "clean_templates":
        clean_templates();
        clear_cache();
        header("location: " . XOOPS_URL . "/admin.php");
        exit;

    case "auto_templates":
        auto_templates();
        header("location: " . XOOPS_URL . "/admin.php");
        exit;
    case "theme_in_allowed":
        theme_in_allowed();
        header("location: " . XOOPS_URL . "/admin.php");
        exit;
    case "auth_method_xoops":
        auth_method_xoops();
        header("location: " . XOOPS_URL . "/admin.php");
        exit;
    case "tad_adm_power":
        tad_adm_power($tad_adm_mid);
        header("location: " . XOOPS_URL . "/admin.php");
        exit;

    case "sql_mode":
        sql_mode();
        header("location: " . XOOPS_URL . "/admin.php");
        exit;

}

// 檢查請求方法與 XOOPS Token，失敗就導回後台首頁
function tad_simple_check_token($op)
{
    global $xoopsConfig;

    $lang_file = __DIR__ . "/language/{$xoopsConfig['language']}/admin.php";
    if (!is_file($lang_file)) {
        $lang_file = __DIR__ . '/language/english/admin.php';
    }
    include_once $lang_file;

    // 修改模組名稱是 x-editable 的 AJAX 請求，頁面不會重新整理，Token 驗證後保留給下一次編輯使用
    $clear_token = ('update_module_title' !== $op);
    if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check($clear_token)) {
        // AJAX 操作（x-editable、拖曳排序）回傳 403，讓前端知道沒有存檔
        if (in_array($op, ['update_module_title', 'sort_modules'], true)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo _TAD_SIMPLE_TOKEN_ERROR;
            exit;
        }
        redirect_header(XOOPS_URL . '/admin.php', 3, _TAD_SIMPLE_TOKEN_ERROR);
    }
}

function module_uninstall($modules)
{
    xoops_loadLanguage('admin/modulesadmin', 'system');
    require_once XOOPS_ROOT_PATH . '/class/xoopsblock.php';
    require_once XOOPS_ROOT_PATH . '/class/template.php';
    require_once XOOPS_ROOT_PATH . '/modules/system/admin/modulesadmin/modulesadmin.php';

    $configHandler = xoops_getHandler('config');

    $xoopsConfig = $configHandler->getConfigsByCat(XOOPS_CONF);

    $msgs = [];
    foreach ($modules as $dirname) {
        $msgs[] = xoops_module_uninstall($dirname);
    }

}

function module_update($modules)
{
    xoops_loadLanguage('admin/modulesadmin', 'system');
    require_once XOOPS_ROOT_PATH . '/class/xoopsblock.php';
    require_once XOOPS_ROOT_PATH . '/class/template.php';
    require_once XOOPS_ROOT_PATH . '/modules/system/admin/modulesadmin/modulesadmin.php';

    $configHandler = xoops_getHandler('config');

    $xoopsConfig = $configHandler->getConfigsByCat(XOOPS_CONF);

    $msgs = [];
    foreach ($modules as $dirname) {
        $msgs[] = xoops_module_update($dirname);
    }
}

// 顯示或隱藏模組
function change_module_display($mid, $weight)
{
    global $xoopsDB;
    if ($weight == 'auto') {
        $sql          = "select max(`weight`)+1 from " . $xoopsDB->prefix('modules') . "  where `isactive`='1'";
        $result       = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        list($weight) = $xoopsDB->fetchRow($result);
    }
    // 只接受整數，避免 SQL 注入
    $weight = (int) $weight;
    $mid    = (int) $mid;
    $sql    = "update " . $xoopsDB->prefix('modules') . " set `weight`='$weight' where `mid`='$mid'";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
}

// 啟動或關閉模組
function change_module_status($mid, $isactive)
{
    global $xoopsDB;
    $isactive = (int) $isactive ? 1 : 0;
    $mid      = (int) $mid;
    $sql      = "update " . $xoopsDB->prefix('modules') . " set `isactive`='$isactive' where `mid`='$mid'";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
}

// 修改模組標題
function update_module_title($mid, $name)
{
    global $xoopsDB;
    $mid = (int) $mid;
    $sql = "update " . $xoopsDB->prefix('modules') . " set `name`=" . $xoopsDB->quoteString((string) $name) . " where `mid`='$mid'";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
}

function sql_mode()
{
    global $xoopsDB;
    // mysqli 一次只能執行一個語句，需分開送出；SET GLOBAL 需要資料庫帳號有 SUPER（或 SYSTEM_VARIABLES_ADMIN）權限
    $sql = "SET GLOBAL sql_mode = 'NO_ENGINE_SUBSTITUTION'";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
    $sql = "SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
}

function tad_adm_power($tad_adm_mid)
{
    global $xoopsDB;
    $tad_adm_mid = (int) $tad_adm_mid;
    $sql         = 'insert into ' . $xoopsDB->prefix('group_permission') . " (gperm_itemid, gperm_groupid, gperm_modid, gperm_name) values('{$tad_adm_mid}', 3, 1, 'module_read')";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
}

function auth_method_xoops()
{
    global $xoopsDB;
    $sql = 'update ' . $xoopsDB->prefix('config') . " set conf_value='xoops' where conf_name='auth_method'";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
}

// 把預設佈景加入可選佈景
function theme_in_allowed()
{
    global $xoopsConfig, $xoopsDB;

    $xoopsConfig['theme_set_allowed'][] = $xoopsConfig['theme_set'];
    $theme_set_allowed                  = $xoopsDB->escape(serialize(array_values(array_unique($xoopsConfig['theme_set_allowed']))));

    $sql = 'update ' . $xoopsDB->prefix('config') . " set conf_value='{$theme_set_allowed}' where conf_name='theme_set_allowed'";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);

}

//清除樣板
function clean_templates($dirs = array(), $files = array())
{
    global $xoopsConfig;

    $isWin = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? true : false;

    $theme_name = $xoopsConfig['theme_set'];
    $all_dir    = array();
    $dir        = XOOPS_ROOT_PATH . "/themes/{$theme_name}/modules/";
    if (is_dir($dir)) {
        if ($dh = opendir($dir)) {
            while (($file = readdir($dh)) !== false) {

                if (substr($file, 0, 1) == '.' or $file == 'system' or $file == 'pm' or $file == 'profile') {
                    continue;
                }

                if (is_dir($dir . $file)) {
                    $mod_dir = $isWin ? iconv("Big5", "UTF-8", $dir . $file) : $dir . $file;
                    tad_simple_delete_directory($mod_dir, true);
                } else {
                    continue;
                }
            }
            closedir($dh);
        }
    }
}

//清除快取
function clear_cache()
{
    $dirnames[] = XOOPS_VAR_PATH . "/caches/smarty_cache";
    $dirnames[] = XOOPS_VAR_PATH . "/caches/smarty_compile";
    $dirnames[] = XOOPS_VAR_PATH . "/caches/xoops_cache";
    foreach ($dirnames as $dirname) {
        if (is_dir($dirname)) {
            tad_simple_delete_directory($dirname);
            $fp = fopen("{$dirname}/index.html", 'w');
            fwrite($fp, '<script>history.go(-1);</script>');
            fclose($fp);
        }
    }
}

//刪除目錄檔案
function tad_simple_delete_directory($dirname, $rmdir = false)
{
    $dir_handle = is_dir($dirname) ? opendir($dirname) : false;

    if (!$dir_handle) {
        return false;
    }

    while ($file = readdir($dir_handle)) {
        if ($file != "." && $file != "..") {
            if (!is_dir($dirname . "/" . $file)) {
                unlink($dirname . "/" . $file);
            } else {
                tad_simple_delete_directory($dirname . '/' . $file, $rmdir);
            }
        }
    }
    closedir($dir_handle);
    if ($rmdir) {
        rmdir($dirname);
    }
    return true;
}

//修改除錯模式
function debug_mode($v = 0)
{
    global $xoopsDB;

    $v   = (int) $v;
    $sql = "update " . $xoopsDB->prefix("config") . " set conf_value='$v' where conf_name='debug_mode'";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
}

//修改自動編譯
function auto_templates()
{
    global $xoopsDB;

    $sql = "update " . $xoopsDB->prefix("config") . " set conf_value='1' where conf_name='theme_fromfile'";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
}

//修改自動編譯
function sort_modules($mids = [])
{
    global $xoopsDB;
    $sort = 1;
    foreach ($mids as $mid) {
        $mid = (int) $mid;
        $sql = "update " . $xoopsDB->prefix("modules") . " set `weight`='{$sort}' where `mid`='{$mid}'";
        $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        $sort++;
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo _TAD_SIMPLE_SORT_DONE . ' (' . date('Y-m-d H:i:s') . ')';
}
