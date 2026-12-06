function init_useractivity_page() {
    initUserActivityPagination()
}

function initUserActivityPagination() {
    var num_entries = parseInt($('#useractivitytotal').val());
    var perpage = parseInt($("#useractivityperpage").val());
    if (num_entries < perpage) {
        $(".useractivityPagination").empty();
        pageUserActivityCallback(0);
    } else {
        var curpage = $("#curpage").val();
        // Create content inside pagination element
        $(".useractivityPagination").mypagination(num_entries, {
            current_page: curpage,
            callback: pageUserActivityCallback,
            items_per_page: perpage, // Show only one item per page
            load_first_page: true,
            num_edge_entries : 1,
            num_display_entries : 5,
            prev_text : '<<',
            next_text : '>>'
        });
    }

}

function pageUserActivityCallback(page_index) {
    var params=new Array();
    params.push({name:'offset', value:page_index});
    params.push({name:'limit',value:$("#useractivityperpage").val()});
    params.push({name: 'datebgn', value: $("#histpage_datebgn").val()});
    params.push({name: 'dateend', value: $("#histpage_dateend").val()});
    params.push({name: 'user', value: $("#histpage_user").val()});
    params.push({name: 'action', value: $(".histpagetop_events").val()});
    var url='/admin/useractionsdata';
    $("#loader").show();
    $.post(url,params,function(response){
        if (response.errors=='') {
            $("#histpagetbl_body").empty().html(response.data.content);
            new SimpleBar(document.getElementById('histpagetbl_body'), { autoHide: false });
            leftmenu_alignment();
            $("#loader").hide();
            /* Change view */
            // init_usercontent_management();
        } else {
            $("#loader").hide();
            show_error(response);
        }
    },'json');

}