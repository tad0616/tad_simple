<!DOCTYPE html>
<html lang="<{$xoops_langcode|default:''}>">
    <head>
        <{include file="$theme_tpl/xo_metas.tpl"}>
        <{assign var="toggle" value="data-bs-toggle"}>
        <{assign var="placement" value="data-bs-placement"}>
        <script>
            // tools.php 的所有操作都以 POST 送出並附上 XOOPS Token
            var tad_simple_tools_url = '<{$xoops_url}>/modules/system/themes/tad_simple/tools.php';
            var tad_simple_token = '<{$tad_simple_token|default:''|escape:'javascript'}>';
            $(document).ready(function(){
                $(document).on('click', '[data-tad-simple-op]', function(e){
                    e.preventDefault();
                    var $link = $(this);
                    var $form = $('<form method="post"></form>').attr('action', tad_simple_tools_url);
                    $form.append($('<input type="hidden" name="op">').val($link.attr('data-tad-simple-op')));
                    $.each(['mid', 'v', 'isactive', 'weight', 'tad_adm_mid'], function(i, key){
                        var val = $link.attr('data-' + key);
                        if (val !== undefined) {
                            $form.append($('<input type="hidden">').attr('name', key).val(val));
                        }
                    });
                    $form.append($('<input type="hidden" name="XOOPS_TOKEN_REQUEST">').val(tad_simple_token));
                    $form.appendTo('body').trigger('submit');
                });
                $('.hide').removeClass('hide').css('display','none');
                $('.tad-simple-editable').editable({'url': tad_simple_tools_url, 'params': function(params){
                    params.op = 'update_module_title';
                    params.XOOPS_TOKEN_REQUEST = tad_simple_token;
                    return params;
                }});
                $('.popwin').colorbox({iframe: true, width:"1160", height:"560",
                onClosed  :function () {
                    window.location.reload();
                }
                });

                $('[<{$toggle|default:''}>="tooltip"]').tooltip();
                $('#modules-sort').sortable({ opacity: 0.6, cursor: 'move', update: function() {
                    var order = $(this).sortable('serialize') + '&op=sort_modules&XOOPS_TOKEN_REQUEST=' + encodeURIComponent(tad_simple_token);
                    $.post(tad_simple_tools_url, order, function(theResponse){
                        window.location.reload();
                    }).fail(function(xhr){
                        alert(xhr.responseText);
                        window.location.reload();
                    });
                }
                });
                $('#all-modules').easyResponsiveTabs({
                    tabidentify: 'admin-vert',
                    type: 'default',
                    width: 'auto',
                    fit: true,
                    closed: false
                });
            });

            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });
        </script>
    </head>
    <body id="<{$xoops_dirname|default:''}>" class="<{$xoops_langcode|default:''}>">
    <{if $clean_mode==1}>
        <{include file="$theme_tpl/xo_page.tpl" }>
    <{else}>
        <!-- 頁首 -->
        <{include file="$theme_tpl/xo_head.tpl"}>
        <{include file="$theme_tpl/xo_page.tpl"}>
        <{include file="$theme_tpl/xo_footer.tpl"}>
    <{/if}>

    </body>
</html>