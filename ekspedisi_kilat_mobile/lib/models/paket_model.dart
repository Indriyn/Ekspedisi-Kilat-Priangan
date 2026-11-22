class PaketModel {
  final int id;
  final String nomorResi;
  final String namaPenerima;
  final String noTeleponPenerima;
  final String kotaTujuan;
  final String alamatTujuan;
  final String statusPaket;
  final bool isCod;
  final double nilaiCod;
  final String tanggalMasuk;
  final String tanggalPenugasan;

  // Informasi tambahan dari detail paket
  final double? beratAktual;
  final double? beratTagih;
  final String? jenisLayanan;
  final double? ongkir;
  final double? biayaCod;
  final int? jumlahGagal;
  final List<RiwayatStatusModel> riwayatStatus;

  PaketModel({
    required this.id,
    required this.nomorResi,
    required this.namaPenerima,
    required this.noTeleponPenerima,
    required this.kotaTujuan,
    required this.alamatTujuan,
    required this.statusPaket,
    required this.isCod,
    required this.nilaiCod,
    required this.tanggalMasuk,
    required this.tanggalPenugasan,
    this.beratAktual,
    this.beratTagih,
    this.jenisLayanan,
    this.ongkir,
    this.biayaCod,
    this.jumlahGagal,
    this.riwayatStatus = const [],
  });

  factory PaketModel.fromJson(Map<String, dynamic> json) {
    double? toDouble(dynamic value) {
      if (value == null) return null;
      if (value is num) return value.toDouble();
      return double.tryParse(value.toString());
    }

    return PaketModel(
      id: (json['id'] as num).toInt(),
      nomorResi: json['nomor_resi']?.toString() ?? '',
      namaPenerima: json['nama_penerima']?.toString() ?? '',
      noTeleponPenerima: json['no_telepon_penerima']?.toString() ?? '',
      kotaTujuan: json['kota_tujuan']?.toString() ?? '',
      alamatTujuan: json['alamat_tujuan']?.toString() ?? '',
      statusPaket: json['status_paket']?.toString() ?? '',
      isCod:
          json['is_cod'] == true ||
          json['is_cod'] == 1 ||
          json['is_cod']?.toString() == '1',
      nilaiCod: toDouble(json['nilai_cod']) ?? 0,
      tanggalMasuk: json['tanggal_masuk']?.toString() ?? '',
      tanggalPenugasan: json['tanggal_penugasan']?.toString() ?? '',
      beratAktual: toDouble(json['berat_aktual']),
      beratTagih: toDouble(json['berat_tagih']),
      jenisLayanan: json['jenis_layanan']?.toString(),
      ongkir: toDouble(json['ongkir']),
      biayaCod: toDouble(json['biaya_cod']),
      jumlahGagal: json['jumlah_gagal'] == null
          ? null
          : (json['jumlah_gagal'] as num).toInt(),
      riwayatStatus:
          (json['riwayat_status'] as List<dynamic>?)
              ?.map(
                (item) => RiwayatStatusModel.fromJson(
                  Map<String, dynamic>.from(item),
                ),
              )
              .toList() ??
          [],
    );
  }
}

class RiwayatStatusModel {
  final String status;
  final String? catatan;
  final String waktu;

  RiwayatStatusModel({required this.status, this.catatan, required this.waktu});

  factory RiwayatStatusModel.fromJson(Map<String, dynamic> json) {
    return RiwayatStatusModel(
      status: json['status']?.toString() ?? '',
      catatan: json['catatan']?.toString(),
      waktu: json['waktu']?.toString() ?? '',
    );
  }
}
