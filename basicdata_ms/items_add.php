<?php

@include_once("/website/class/".$site_db."_info_class.php");
		
/* 使用xajax */
@include_once '/website/xajax/xajax_core/xajax.inc.php';
$xajax = new xajax();

$xajax->registerFunction("processform");

function processform($aFormValues){

	$objResponse = new xajaxResponse();
	
	$pro_id			= trim($aFormValues['pro_id']);
	$caption		= trim($aFormValues['caption']);
		
	if ($caption == "")	{
		$objResponse->script("jAlert('警示', '請輸入項目名稱', 'red', '', 2000);");
		return $objResponse;
		exit;
	}
	
	$mDB = "";
	$mDB = new MywebDB();
	
	//檢查名稱是否重複
	$Qry="select auto_seq from items where pro_id = '$pro_id' and caption = '$caption'";
	$mDB->query($Qry);
	if ($mDB->rowCount() > 0) {
		$mDB->remove();
		$objResponse->script("jAlert('警示', '項目名稱已重複，請重新輸入另一個新的!', 'red', '', 2000);");
		return $objResponse;
		exit;
	}
	
	//存入實體資料庫中
  
	$n = 0;
	//先取得目前的排序索引數
	$Qry = "select auto_seq from items where pro_id = '$pro_id'";
	$mDB->query($Qry);
	$n = $mDB->rowCount() + 1;
	
	$Qry = "insert into items (caption,orderby,pro_id) values ('$caption','$n','$pro_id')";
	$mDB->query($Qry);

	$mDB->remove();
	$objResponse->script("myDraw();");
	$objResponse->script("art.dialog.tips('已新增!',1);");
	$objResponse->script("parent.$.fancybox.close();");
	
	return $objResponse;
}

$xajax->processRequest();

$show_title = "項目新增";

$pro_id = $_GET['pro_id'];

$show_center=<<<EOT
<style>

.card_full {
	width:100%;
	height:100vh;
}

#full {
	width: 100%;
	height: 100%;
}

#info_container {
	width: 100% !Important;
	margin: 10px auto !Important;
}

</style>
<div class="card card_full">
	<div id="full" class="card-body data-overlayscrollbars-initialize">
		<div id="info_container">
			<form method="post" id="addForm" name="addForm" enctype="multipart/form-data" action="javascript:void(null);">
				<div class="field_container3 px-5">
					<div class="pb-1 size14 weight">項目名稱:</div> 
					<div>
						<input type="text" class="inputtext" id="caption" name="caption" size="50" maxlength="160" style="width:100%;"/>
					</div> 
				</div>
				<div class="form_btn_div">
					<input type="hidden" name="pro_id" value="$pro_id" />
					<button id="append" class="btn btn-primary" type="button" onclick="CheckValue(this.form);" style="padding: 10px;margin-right: 10px;"><i class="bi bi-check-lg green"></i>&nbsp;&nbsp;確定新增</button>
					<button class="btn btn-danger" type="button" onclick="parent.$.fancybox.close();" style="padding: 10px;"><i class="bi bi-power"></i>&nbsp;&nbsp;關閉</button>
				</div>
			</form>
		</div>
	</div>
</div>
<script type="text/javascript">

function CheckValue(thisform) {
	xajax_processform(xajax.getFormValues('addForm'));
	thisform.submit();
}

var myDraw = function(){
	var oTable;
	oTable = parent.$('#db_table').dataTable();
	oTable.fnDraw(false);
}

$(document).ready(async function() {
	//等待其他資源載入完成，此方式適用大部份瀏覽器
	await new Promise(resolve => setTimeout(resolve, 100));
	$('#caption').focus();
});



// 取得表單和預設按鈕
const form = document.getElementById('addForm');
const defaultButton = document.getElementById('append');

// 監聽表單的提交事件
form.addEventListener('submit', function(event) {
    event.preventDefault(); // 防止表單的默認提交行為

    // 執行按鈕的預設操作
    defaultButton.click();
});

// 或者，監聽整個窗口的「Enter」鍵按下事件
window.addEventListener('keydown', function(event) {
    // 確認是否按下了「Enter」鍵
    if (event.key === 'Enter') {
        event.preventDefault(); // 防止表單的默認提交行為

        // 執行按鈕的預設操作
        defaultButton.click();
    }
});


</script>

EOT;

?>