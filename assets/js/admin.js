/**
 * Raffle for WooCommerce - Admin Scripts
 *
 * @package RaffleForWooCommerce
 * @since   1.0.0
 */

/* global jQuery, rfwc_admin_params */

(function ($) {
  "use strict";

  /**
   * Toggle prize fields based on selected prize type.
   *
   * @param {string} prizeType The selected prize type value.
   */
  function togglePrizeFields(prizeType) {
    $(".rfwc-prize-product-fields").toggleClass(
      "rfwc-hidden",
      prizeType !== "product"
    );
    $(".rfwc-prize-credit-fields").toggleClass(
      "rfwc-hidden",
      prizeType !== "store_credit"
    );
    $(".rfwc-prize-custom-fields").toggleClass(
      "rfwc-hidden",
      prizeType !== "custom"
    );
  }

  /**
   * Update prize tier visibility based on number of winners.
   *
   * @param {number} numWinners The number of winners selected.
   */
  function updatePrizeTiers(numWinners) {
    numWinners = parseInt(numWinners, 10) || 1;
    numWinners = Math.max(1, Math.min(5, numWinners));

    // Show/hide tier fields based on number of winners.
    // Find fields by their ID pattern and show/hide the parent .form-field wrapper.
    for (var tier = 1; tier <= 5; tier++) {
      var shouldShow = tier <= numWinners;

      // Product prize fields.
      $("#_rfwc_prize_product_" + tier)
        .closest(".form-field")
        .toggle(shouldShow);

      // Credit amount fields.
      $("#_rfwc_prize_credit_" + tier)
        .closest(".form-field")
        .toggle(shouldShow);

      // Custom prize description fields.
      $("#_rfwc_prize_description_" + tier)
        .closest(".form-field")
        .toggle(shouldShow);

      // Custom prize value fields.
      $("#_rfwc_prize_value_" + tier)
        .closest(".form-field")
        .toggle(shouldShow);
    }
  }

  var RFWAdmin = {
    init: function () {
      this.bindEvents();
      this.initProductType();
      this.initDatePickers();
      this.initPrizeTypeToggle();
      this.initPrizeTiers();
    },

    bindEvents: function () {
      $("#product-type").on("change", this.onProductTypeChange);

      // Use event delegation for prize type change (jQuery).
      $(document).on("change", "#_rfwc_prize_type", function () {
        togglePrizeFields($(this).val());
      });

      // Handle number of winners change.
      $(document).on("change", "#_rfwc_number_of_winners", function () {
        updatePrizeTiers($(this).val());
      });

      // Also bind native event for compatibility.
      document.addEventListener("change", function (e) {
        if (e.target && e.target.id === "_rfwc_prize_type") {
          togglePrizeFields(e.target.value);
        }
        if (e.target && e.target.id === "_rfwc_number_of_winners") {
          updatePrizeTiers(e.target.value);
        }
      });

      $(document).on("click", ".rfwc-draw-winner", this.onDrawWinner);
    },

    initProductType: function () {
      $("#product-type").trigger("change");
    },

    initDatePickers: function () {
      $("#raffle_product_data .date-picker").datepicker({
        dateFormat: "yy-mm-dd",
        numberOfMonths: 1,
        showButtonPanel: true,
      });
    },

    initPrizeTypeToggle: function () {
      // Initialize prize type toggle on page load.
      var $prizeType = $("#_rfwc_prize_type");
      if ($prizeType.length) {
        togglePrizeFields($prizeType.val());
      }
    },

    initPrizeTiers: function () {
      // Initialize prize tier visibility on page load.
      var $numWinners = $("#_rfwc_number_of_winners");
      if ($numWinners.length) {
        updatePrizeTiers($numWinners.val());
      }
    },

    onProductTypeChange: function () {
      var isRaffle = $(this).val() === "raffle";

      $(".show_if_raffle").toggle(isRaffle);
      $(".hide_if_raffle").toggle(!isRaffle);

      if (isRaffle) {
        $("#_virtual").prop("checked", true).trigger("change");
        // Show General tab and its content for pricing fields.
        $(".general_options").show();
        $("li.general_tab").show();
        $(".show_if_simple").show();
        $(".pricing").show();
        // Ensure the general product data panel is visible.
        $("#general_product_data").show();
      }
    },

    onDrawWinner: function (e) {
      e.preventDefault();

      if (!window.confirm(rfwc_admin_params.i18n.confirm_draw)) {
        return;
      }

      var $button = $(this);
      var raffleId = $button.data("raffle-id");

      $button.prop("disabled", true).addClass("updating-message");

      $.ajax({
        url: rfwc_admin_params.ajax_url,
        type: "POST",
        data: {
          action: "rfwc_draw_winner",
          raffle_id: raffleId,
          nonce: rfwc_admin_params.nonce,
        },
        success: function (response) {
          if (response.success) {
            window.location.reload();
          } else {
            window.alert(response.data.message || "Error drawing winner.");
            $button.prop("disabled", false).removeClass("updating-message");
          }
        },
        error: function () {
          window.alert("Error drawing winner. Please try again.");
          $button.prop("disabled", false).removeClass("updating-message");
        },
      });
    },
  };

  $(document).ready(function () {
    RFWAdmin.init();

    // Handle welcome notice dismissal.
    $('.notice[data-notice="rfwc-welcome"]').on(
      "click",
      ".notice-dismiss",
      function () {
        if (
          typeof rfwc_admin_params !== "undefined" &&
          rfwc_admin_params.dismiss_nonce
        ) {
          $.post(rfwc_admin_params.ajax_url, {
            action: "rfwc_dismiss_welcome_notice",
            nonce: rfwc_admin_params.dismiss_nonce,
          });
        }
      }
    );
  });
})(jQuery);
