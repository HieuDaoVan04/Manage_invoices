/**
 * File: js/invoices.js
 * Chức năng: Xử lý tương tác trên trang Hóa đơn (tính toán, thêm sản phẩm, lưu).
 * Cập nhật: SỬ DỤNG DROPDOWN (SELECT) CHO ĐỐI TÁC thay vì input tìm kiếm.
 */

$(document).ready(function () {
  // Lấy config từ PHP
  const currentInvoiceId = window.AppConfig.currentInvoiceId;
  const sessionMaNv = window.AppConfig.sessionMaNv;
  const partnerType = window.AppConfig.partnerType; // KH hoặc NCC

  // Biến mới: Select cho Đối tác (thay thế $partnerInput và $partnerIdInput cũ)
  const $partnerSelect = $("#partnerSelect");
  const $currentPartnerIdDisplay = $("#currentPartnerId");

  // --- GUARDRAIL: KHÓA TƯƠNG TÁC KHI Ở CHẾ ĐỘ CHỈ XEM ---
  if (currentInvoiceId > 0) {
    // Nếu đang xem, chỉ cho phép in ấn, không cần logic tạo/sửa
    return;
  }

  // Cập nhật hiển thị Mã Đối tác khi dropdown thay đổi
  $partnerSelect.on("change", function () {
    $currentPartnerIdDisplay.text($(this).val());
    // Xóa trạng thái lỗi khi người dùng chọn một đối tác
    $(this).removeClass("is-invalid");
  });

  // --- HÀM TIỆN ÍCH ---
  function formatCurrency(amount) {
    return new Intl.NumberFormat("vi-VN", {
      style: "currency",
      currency: "VND",
      minimumFractionDigits: 0,
    })
      .format(amount)
      .replace("₫", " vnđ");
  }

  function checkEmptyInvoice() {
    if ($(".product-row").length === 0) {
      if ($(".empty-invoice-message").length === 0) {
        const emptyMessageHtml =
          '<div class="alert alert-warning empty-invoice-message">Hóa đơn này chưa có sản phẩm nào.</div>';
        $productDetailList.prepend(emptyMessageHtml);
      }
      $("#btnSaveInvoice").prop("disabled", true);
    } else {
      $(".empty-invoice-message").remove();
      $("#btnSaveInvoice").prop("disabled", false);
    }
  }

  // --- 1. LOGIC TÍNH TOÁN TỔNG TIỀN ---
  function updateGrandTotal() {
    let grandTotal = 0;
    $(".product-row").each(function () {
      const price = parseFloat($(this).data("price")) || 0;
      const qty = parseInt($(this).find(".quantity-input").val()) || 0;
      const subtotal = price * qty;

      $(this).find(".total-price").text(formatCurrency(subtotal));
      grandTotal += subtotal;
    });

    $("#grandTotalText").text(formatCurrency(grandTotal));
    checkEmptyInvoice();
  }

  // --- 2. LOGIC DỰNG HTML DÒNG SẢN PHẨM ---
  function buildProductRowHTML(item) {
    const formattedPrice = formatCurrency(item.GiaBan);
    const subtotal = item.GiaBan * item.SoLuong;
    const formattedSubtotal = formatCurrency(subtotal);
    const tonkho = item.TonKho || 99999; // Lấy tồn kho để giới hạn

    return `
            <div class="row g-0 align-items-center py-2 border-bottom product-row"
                data-product-id="${item.MaSP}"
                data-price="${item.GiaBan}"
                data-tonkho="${tonkho}">
                <div class="col-md-5 d-flex align-items-center">
                    <div class="pe-3">
                        <h6 class="card-title text-primary mb-1 me-2 fw-bold">${item.TenSP}</h6>
                        <p class="card-text mb-0">
                            <small class="text-muted me-2">Mã SP: ${item.MaSP} | ĐVT: ${item.DV} | Tồn: ${tonkho}</small>
                        </p>
                    </div>
                </div>
                <div class="col-md-2 text-end">
                    <p class="mb-0 small text-muted">${formattedPrice}</p>
                </div>
                <div class="col-md-2">
                    <div class="input-group input-group-sm w-75 mx-auto">
                        <button class="btn btn-outline-secondary btn-minus" type="button" data-id="${item.MaSP}">
                            <i class="fas fa-minus"></i>
                        </button>
                        <input type="number" class="form-control text-center quantity-input"
                            id="qty_${item.MaSP}" data-id="${item.MaSP}" value="${item.SoLuong}" min="1" max="${tonkho}"/>
                        <button class="btn btn-outline-secondary btn-plus" type="button" data-id="${item.MaSP}">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <div class="text-center mt-2">
                        <a href="#" class="btn btn-sm btn-danger btn-delete-item" title="Xóa sản phẩm" data-id="${item.MaSP}">
                            <i class="fas fa-trash-alt"></i> Xóa
                        </a>
                    </div>
                </div>
                <div class="col-md-3 p-3 text-end">
                    <p class="mb-0 text-success fw-bold fs-5 total-price">${formattedSubtotal}</p>
                </div>
            </div>
        `;
  }

  // --- 3. LOGIC SỰ KIỆN SẢN PHẨM (Tăng/Giảm/Xóa) ---
  const $productDetailList = $("#productDetailList");

  // Sửa lỗi lặp sản phẩm: Chỉ gắn sự kiện một lần thông qua $productDetailList.on()
  $productDetailList.off().on("click", ".btn-plus, .btn-minus", function () {
    const masp = $(this).data("id");
    const $row = $(this).closest(".product-row");
    const tonkho = parseInt($row.data("tonkho")) || 99999;
    const $input = $(`#qty_${masp}`);
    let currentQty = parseInt($input.val());

    if ($(this).hasClass("btn-plus")) {
      // Kiểm tra tồn kho chỉ khi là Hóa đơn BÁN
      if (partnerType === "KH" && currentQty >= tonkho) {
        alert(`Số lượng không thể vượt quá Tồn Kho: ${tonkho}`);
        return;
      }
      currentQty++;
    } else if ($(this).hasClass("btn-minus") && currentQty > 1) {
      currentQty--;
    } else if ($(this).hasClass("btn-minus") && currentQty === 1) {
      if (confirm("Bạn có muốn xóa sản phẩm này khỏi hóa đơn?")) {
        $(this).closest(".product-row").remove();
        updateGrandTotal();
        return;
      }
    }

    $input.val(currentQty);
    updateGrandTotal();
  });

  $productDetailList.on("change", ".quantity-input", function () {
    const $row = $(this).closest(".product-row");
    const tonkho = parseInt($row.data("tonkho")) || 99999;
    let currentQty = parseInt($(this).val());

    if (isNaN(currentQty) || currentQty < 1) {
      currentQty = 1;
    }

    // Kiểm tra tồn kho chỉ khi là Hóa đơn BÁN
    if (partnerType === "KH" && currentQty > tonkho) {
      alert(`Số lượng không thể vượt quá Tồn Kho: ${tonkho}`);
      currentQty = tonkho;
    }

    $(this).val(currentQty);
    updateGrandTotal();
  });

  $productDetailList.on("click", ".btn-delete-item", function (e) {
    e.preventDefault();
    if (confirm("Bạn có chắc chắn muốn xóa sản phẩm này khỏi hóa đơn không?")) {
      $(this).closest(".product-row").remove();
      updateGrandTotal();
    }
  });

  // --- 4. LOGIC THÊM SẢN PHẨM TỪ MODAL ---
  $("#availableProductsTable")
    .off("click")
    .on("click", ".btn-add-to-invoice", function () {
      const $row = $(this).closest(".product-item");
      const masp = $row.data("masp");
      const qty = parseInt($row.find(".modal-qty-input").val());
      const tonkho = parseInt($row.data("tonkho"));

      if (qty <= 0) {
        alert("Số lượng phải lớn hơn 0.");
        return;
      }

      // Kiểm tra tồn kho chỉ khi là Hóa đơn BÁN
      if (partnerType === "KH" && qty > tonkho) {
        alert(`Số lượng thêm (${qty}) vượt quá tồn kho (${tonkho}).`);
        return;
      }

      const item = {
        MaSP: masp,
        TenSP: $row.data("tensp"),
        GiaBan: parseFloat($row.data("giaban")),
        SoLuong: qty, // Tên biến tạm thời để tính toán
        DV: $row.data("dv"),
        TonKho: tonkho,
      };

      const $existingRow = $productDetailList.find(
        `.product-row[data-product-id="${masp}"]`
      );

      if ($existingRow.length) {
        // Sản phẩm đã có: Tăng số lượng
        const $input = $existingRow.find(".quantity-input");
        let newQty = parseInt($input.val()) + qty;

        // Kiểm tra lại tồn kho sau khi cộng dồn (chỉ áp dụng cho HĐ Bán)
        if (partnerType === "KH" && newQty > tonkho) {
          alert(`Tổng số lượng (${newQty}) vượt quá tồn kho (${tonkho}).`);
          newQty = tonkho; // Giới hạn bằng tồn kho
        }
        $input.val(newQty);
      } else {
        // Sản phẩm chưa có: Thêm dòng mới
        const html = buildProductRowHTML(item);
        $productDetailList.append(html);
      }

      $("#addProductModal").modal("hide");
      updateGrandTotal();
      // Reset input số lượng trong modal sau khi thêm
      $row.find(".modal-qty-input").val(1);
    });

  // --- 5. LOGIC LƯU HÓA ĐƠN (save_invoice) ---
  function collectInvoiceData() {
    // Lấy MaDoiTac trực tiếp từ Select
    const partnerId = $partnerSelect.val();
    // Lấy tên đối tác (chỉ để hiển thị trong confirm)
    const partnerName = $partnerSelect.find("option:selected").text().trim();
    const invoiceDate = $("#invoiceDate").val();

    if (partnerId === "" || partnerId === null) {
      $partnerSelect.addClass("is-invalid");
      alert(
        "Vui lòng chọn một Đối tác hợp lệ (Khách hàng hoặc Nhà Cung Cấp) trước khi lưu."
      );
      return null;
    }

    const details = [];
    let grandTotalCheck = 0;

    $(".product-row").each(function () {
      const masp = $(this).data("product-id");
      const price = parseFloat($(this).data("price")) || 0;
      const qty = parseInt($(this).find(".quantity-input").val()) || 0;
      const subtotal = price * qty;

      grandTotalCheck += subtotal; // Tính tổng tiền từ chi tiết để xác thực

      details.push({
        // Tên biến ĐỒNG BỘ với save_invoice.php
        MaSP: masp,
        SL: qty,
        GiaBan: price, // GiaBanTaiThoiDiem
        ThanhTien: subtotal,
      });
    });

    if (details.length === 0) {
      alert("Vui lòng thêm ít nhất một sản phẩm vào hóa đơn.");
      return null;
    }

    // Lấy Tổng tiền từ hiển thị, nhưng dùng grandTotalCheck để xác thực
    const grandTotal = grandTotalCheck;

    return {
      action: "create",
      // Tên biến ĐỒNG BỘ với save_invoice.php
      LoaiHD: partnerType === "KH" ? "Bán" : "Nhập",
      MaDoiTac: partnerId, // Đã lấy từ $partnerSelect
      NgayLap: invoiceDate,
      MaNV: sessionMaNv,
      TongTien: grandTotal,
      ChiTiet: details, // Đã đổi tên thành ChiTiet
    };
  }

  $("#btnSaveInvoice")
    .off("click")
    .on("click", function () {
      const invoiceData = collectInvoiceData();
      if (!invoiceData) return;

      const partnerName = $partnerSelect.find("option:selected").text().trim(); // Lấy lại tên để confirm

      if (
        !confirm(
          `Xác nhận Lưu Hóa Đơn ${
            invoiceData.LoaiHD
          } cho ${partnerName} với Tổng tiền ${formatCurrency(
            invoiceData.TongTien
          )}?`
        )
      ) {
        return;
      }

      const $btn = $(this);
      $btn
        .prop("disabled", true)
        .html(
          '<span class="spinner-border spinner-border-sm me-2"></span> Đang xử lý...'
        );

      $.ajax({
        url: "/QUANLYBANHANG/process/save_invoice.php", // Đã đổi tên thành save_invoice.php
        method: "POST",
        contentType: "application/json",
        data: JSON.stringify(invoiceData),
        dataType: "json",
        success: function (response) {
          if (response.success) {
            sessionStorage.setItem(
              "crud_message",
              `Tạo hóa đơn ${response.MaHD} thành công!`
            );
            sessionStorage.setItem("crud_message_type", "success");

            // Chuyển hướng sang chế độ xem chi tiết
            window.location.href = `invoices.php?type=${
              partnerType === "KH" ? "ban" : "nhap"
            }&mahd=${response.MaHD}`;
          } else {
            alert("Lỗi khi lưu hóa đơn: " + response.message);
          }
        },
        error: function (xhr) {
          console.error("Lỗi AJAX Lưu Hóa Đơn:", xhr.responseText);
          alert("Lỗi kết nối hệ thống. Vui lòng thử lại.");
        },
        complete: function () {
          $btn
            .prop("disabled", false)
            .html(
              '<i class="fas fa-file-export"></i> Lưu Hóa Đơn & Chuyển Đang Chờ'
            );
        },
      });
    });

  // --- KHỞI TẠO CUỐI CÙNG ---
  updateGrandTotal();
});
