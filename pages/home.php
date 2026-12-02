<?php include __DIR__ . '/../components/header.php'; ?>

<section class="hero">
  <h1>Tìm phòng trọ phù hợp cho sinh viên</h1>
  <p>Liên hệ trực tiếp chủ trọ, không qua môi giới.</p>
  <form class="search-box" method="get" action="home.php">
    <input type="text" name="keyword" placeholder="Nhập địa điểm (VD: Cầu Giấy)">
    <input type="number" name="max_price" placeholder="Giá tối đa (VNĐ)">
    <button class="btn btn-orange" type="submit">Tìm kiếm</button>
  </form>
</section>

<h2>Phòng đang cho thuê</h2>

<div class="room-grid">

  <div class="card">
    <div class="card-img">Chưa có ảnh</div>
    <div class="card-body">
      <h3>Phòng P101</h3>
      <span class="badge badge-available">Còn trống</span>
      <p class="address">12 Nguyễn Trãi, Thanh Xuân, Hà Nội</p>
      <p class="price">2.500.000đ / tháng</p>
      <p class="address">20 m² · Tối đa 2 người</p>
    </div>
    <div class="card-footer">
      <span>Chủ trọ: Nguyễn Văn Chủ</span>
      <a class="btn" href="room_detail.php?id=1">Xem chi tiết</a>
    </div>
  </div>

  <div class="card">
    <div class="card-img">Chưa có ảnh</div>
    <div class="card-body">
      <h3>Phòng P102</h3>
      <span class="badge badge-available">Còn trống</span>
      <p class="address">12 Nguyễn Trãi, Thanh Xuân, Hà Nội</p>
      <p class="price">3.000.000đ / tháng</p>
      <p class="address">25 m² · Tối đa 3 người</p>
    </div>
    <div class="card-footer">
      <span>Chủ trọ: Nguyễn Văn Chủ</span>
      <a class="btn" href="room_detail.php?id=2">Xem chi tiết</a>
    </div>
  </div>

  <div class="card">
    <div class="card-img">Chưa có ảnh</div>
    <div class="card-body">
      <h3>Phòng P201</h3>
      <span class="badge badge-rented">Đã thuê</span>
      <p class="address">45 Lê Văn Lương, Cầu Giấy, Hà Nội</p>
      <p class="price">2.000.000đ / tháng</p>
      <p class="address">18 m² · Tối đa 2 người</p>
    </div>
    <div class="card-footer">
      <span>Chủ trọ: Nguyễn Văn Chủ</span>
      <a class="btn" href="room_detail.php?id=3">Xem chi tiết</a>
    </div>
  </div>

</div>

<?php include __DIR__ . '/../components/footer.php'; ?>