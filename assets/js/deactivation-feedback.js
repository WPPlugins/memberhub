(function ($) {
  "use strict";

  $(document).ready(function () {
    var $modal = $("#memberhub-deactivation-modal");
    var deactivateUrl = "";

    // Intercept the deactivate link click for this plugin
    $(
      'tr[data-slug="' +
        memberhub_deactivation.slug +
        '"] .deactivate a, tr[data-plugin="' +
        memberhub_deactivation.slug +
        '/memberhub.php"] .deactivate a'
    ).on("click", function (e) {
      e.preventDefault();
      deactivateUrl = $(this).attr("href");
      $modal.fadeIn(200);
    });

    // Close modal on overlay click
    $modal
      .find(".memberhub-deactivation-modal-overlay")
      .on("click", function () {
        $modal.fadeOut(200);
      });

    // Show/hide detail input based on selected reason
    $modal
      .find('input[name="memberhub_deactivation_reason"]')
      .on("change", function () {
        $modal.find(".memberhub-deactivation-detail").slideUp(150);

        var $detail = $(this)
          .closest("li")
          .find(".memberhub-deactivation-detail");
        if ($detail.length) {
          $detail.slideDown(150).focus();
        }

        $modal
          .find(".memberhub-deactivation-submit")
          .prop("disabled", false);
      });

    // Skip & Deactivate
    $modal.find(".memberhub-deactivation-skip").on("click", function () {
      window.location.href = deactivateUrl;
    });

    // Submit & Deactivate
    $modal.find(".memberhub-deactivation-submit").on("click", function () {
      var $btn = $(this);
      var reason = $modal
        .find('input[name="memberhub_deactivation_reason"]:checked')
        .val();
      var detail = $modal
        .find('input[name="memberhub_deactivation_reason"]:checked')
        .closest("li")
        .find(".memberhub-deactivation-detail")
        .val();

      if (!reason) {
        window.location.href = deactivateUrl;
        return;
      }

      $btn.text("Submitting...").prop("disabled", true);

      $.ajax({
        url: memberhub_deactivation.ajax_url,
        type: "POST",
        data: {
          action: "memberhub_deactivation_feedback",
          nonce: memberhub_deactivation.nonce,
          reason: reason,
          detail: detail || "",
        },
        complete: function () {
          window.location.href = deactivateUrl;
        },
      });
    });
  });
})(jQuery);
