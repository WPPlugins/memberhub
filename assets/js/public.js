(function ($) {

	$(document).ready(function () {
    
      /**
       * Package change description
       */
      let package  = $('#package :selected').val();
      selected_package(package);

      $('.package').on('change',function(){
        let _this = $(this);
        let package         = _this.val();
        if (_this.attr('type')  == 'checkbox') {
            $('.package').prop('checked', false);
            _this.prop('checked', true)
        }
        selected_package(package);
      });

      function selected_package(package) {
          let package_id      = $(`.id-${package}`).data(`id`);
          let package_name    = $(`.plan_name-${package}`).data(`plan_name`);
          let package_price   = $(`.price-${package}`).data(`price`);
          let package_desc    = $(`.plan-desc-${package}`).data(`desc`);
          $(`.package-docs`).html('').html(package_desc);

          let hidden_field = [
              {name:'id',value:package_id},
              {name:'price',value:package_price},
              {name:'plan_name',value:package_name},
          ];
          
          $(`#add-to-cart`).val(package_id);

          hidden_field.forEach(element => {
              $(`#${element.name}`).val(element.value);
          });
      }

    });

})(jQuery);