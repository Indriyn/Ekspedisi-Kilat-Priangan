class CodModel {
  final KurirCodModel kurir;
  final RingkasanCodModel ringkasan;
  final List<DaftarCodModel> daftarPaket;

  CodModel({
    required this.kurir,
    required this.ringkasan,
    required this.daftarPaket,
  });

  factory CodModel.fromJson(Map<String, dynamic> json) {
    return CodModel(
      kurir: KurirCodModel.fromJson(
        Map<String, dynamic>.from(json['kurir'] ?? {}),
      ),
      ringkasan: RingkasanCodModel.fromJson(
        Map<String, dynamic>.from(json['ringkasan'] ?? {}),
      ),
      daftarPaket:
          (json['daftar_paket'] as List<dynamic>?)
              ?.map(
                (item) =>
                    DaftarCodModel.fromJson(Map<String, dynamic>.from(item)),
              )
              .toList() ??
          [],
    );
  }
}

class KurirCodModel {
  final int id;
  final String kodeKurir;
  final String nama;

  KurirCodModel({
    required this.id,
    required this.kodeKurir,
    required this.nama,
  });

  factory KurirCodModel.fromJson(Map<String, dynamic> json) {
    return KurirCodModel(
      id: (json['id'] as num).toInt(),
      kodeKurir: json['kode_kurir']?.toString() ?? '',
      nama: json['nama']?.toString() ?? '',
    );
  }
}

class RingkasanCodModel {
  final int jumlahPaket;
  final double totalCod;
  final double totalDisetor;
  final double totalBelumDisetor;

  RingkasanCodModel({
    required this.jumlahPaket,
    required this.totalCod,
    required this.totalDisetor,
    required this.totalBelumDisetor,
  });

  factory RingkasanCodModel.fromJson(Map<String, dynamic> json) {
    double toDouble(dynamic value) {
      if (value == null) return 0;
      if (value is num) return value.toDouble();
      return double.tryParse(value.toString()) ?? 0;
    }

    return RingkasanCodModel(
      jumlahPaket: (json['jumlah_paket'] as num?)?.toInt() ?? 0,
      totalCod: toDouble(json['total_cod']),
      totalDisetor: toDouble(json['total_disetor']),
      totalBelumDisetor: toDouble(json['total_belum_disetor']),
    );
  }
}

class DaftarCodModel {
  final int id;
  final String nomorResi;
  final String namaPenerima;
  final double nilaiCod;
  final String statusSetoran;
  final double jumlahSetoran;
  final String? tanggalSetoran;

  DaftarCodModel({
    required this.id,
    required this.nomorResi,
    required this.namaPenerima,
    required this.nilaiCod,
    required this.statusSetoran,
    required this.jumlahSetoran,
    this.tanggalSetoran,
  });

  factory DaftarCodModel.fromJson(Map<String, dynamic> json) {
    double toDouble(dynamic value) {
      if (value == null) return 0;
      if (value is num) return value.toDouble();
      return double.tryParse(value.toString()) ?? 0;
    }

    return DaftarCodModel(
      id: (json['id'] as num).toInt(),
      nomorResi: json['nomor_resi']?.toString() ?? '',
      namaPenerima: json['nama_penerima']?.toString() ?? '',
      nilaiCod: toDouble(json['nilai_cod']),
      statusSetoran: json['status_setoran']?.toString() ?? '',
      jumlahSetoran: toDouble(json['jumlah_setoran']),
      tanggalSetoran: json['tanggal_setoran']?.toString(),
    );
  }
}
