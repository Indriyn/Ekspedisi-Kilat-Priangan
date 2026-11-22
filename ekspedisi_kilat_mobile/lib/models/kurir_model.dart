class KurirModel {
  final int id;
  final String kodeKurir;
  final String nama;

  KurirModel({required this.id, required this.kodeKurir, required this.nama});

  factory KurirModel.fromJson(Map<String, dynamic> json) {
    return KurirModel(
      id: (json['id'] as num).toInt(),
      kodeKurir: json['kode_kurir']?.toString() ?? '',
      nama: json['nama']?.toString() ?? '',
    );
  }

  Map<String, dynamic> toJson() {
    return {'id': id, 'kode_kurir': kodeKurir, 'nama': nama};
  }
}

class LoginDataModel {
  final String accessToken;
  final String tokenType;
  final bool forceChangePassword;
  final KurirModel kurir;

  LoginDataModel({
    required this.accessToken,
    required this.tokenType,
    required this.forceChangePassword,
    required this.kurir,
  });

  factory LoginDataModel.fromJson(Map<String, dynamic> json) {
    return LoginDataModel(
      accessToken: json['access_token']?.toString() ?? '',
      tokenType: json['token_type']?.toString() ?? 'Bearer',
      forceChangePassword: json['force_change_password'] == true,
      kurir: KurirModel.fromJson(
        Map<String, dynamic>.from(json['kurir'] ?? {}),
      ),
    );
  }
}
