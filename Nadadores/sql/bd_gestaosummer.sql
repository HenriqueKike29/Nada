-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 03/12/2026 às 17:43
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `bd_gestaosummer`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `adminteste`
--
CREATE DATABASE bd_gestaosummer;

USE bd_gestaosummer;

CREATE TABLE `adminteste` (
  `Nome` varchar(200) NOT NULL,
  `Pass` varchar(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `adminteste`
--

INSERT INTO `adminteste` (`Nome`, `Pass`) VALUES
('admin', '321');

-- --------------------------------------------------------

--
-- Estrutura para tabela `materiais`
--

CREATE TABLE `materiais` (
  `MateriaisID` int(11) NOT NULL,
  `Nome` varchar(225) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `materiais`
--

INSERT INTO `materiais` (`MateriaisID`, `Nome`) VALUES
(3, 'Bandagem'),
(14, 'Gelo'),
(12, 'Outro item'),
(8, 'Pensos'),
(11, 'Spray');

-- --------------------------------------------------------

--
-- Estrutura para tabela `praias`
--

CREATE TABLE `praias` (
  `PraiaID` int(11) NOT NULL,
  `Nome` varchar(225) NOT NULL,
  `Activa` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `praias`
--

INSERT INTO `praias` (`PraiaID`, `Nome`, `Activa`) VALUES
(8, 'Senhor da Pedra', 1),
(9, 'Praia de Lavadores', 1),
(10, 'Praia de Matosas', 1),
(11, 'Praia da Madalena ', 1),
(13, 'Praia de Gondarém', 1),
(15, 'Praia da Granja', 1),
(21, 'GaiaShopping', 0),
(22, 'Praia de Espinho', 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_curativos`
--

CREATE TABLE `tb_curativos` (
  `tb_curativosID` int(11) NOT NULL,
  `PraiaID` int(11) NOT NULL,
  `Genero` enum('M','F','O') NOT NULL,
  `Idade` int(11) NOT NULL,
  `Resumo_incidente` varchar(225) NOT NULL,
  `UtilizadorID` int(10) UNSIGNED DEFAULT NULL,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp(),
  `Hora` varchar(20) NOT NULL
) ;

--
-- Despejando dados para a tabela `tb_curativos`
--

INSERT INTO `tb_curativos` (`tb_curativosID`, `PraiaID`, `Genero`, `Idade`, `Resumo_incidente`, `UtilizadorID`, `DataCriacao`, `Hora`) VALUES
(6, 8, 'M', 15, 'caiu', 4, '2026-07-09 11:07:46', '03:03'),
(7, 11, 'M', 15, 'aba', 4, '2026-07-09 15:55:26', '22:02'),
(8, 13, 'M', 13, 'a', 3, '2026-07-10 09:28:43', ''),
(9, 15, 'F', 14, 'nsei', 4, '2026-07-10 15:43:05', ''),
(11, 13, 'M', 22, 'asas', 2, '2026-07-13 14:29:03', '11:11'),
(12, 15, 'M', 14, 'nsei', 3, '2026-07-13 14:44:54', ''),
(13, 15, 'M', 10, '233333333333333', 3, '2026-07-16 10:13:15', '22:22'),
(14, 15, 'M', 15, 'a', 2, '2026-07-16 10:19:52', '23:25'),
(15, 11, 'M', 13, '1', 3, '2026-07-16 11:00:23', '22:22'),
(16, 15, 'M', 13, 'b', 3, '2026-07-16 11:01:38', '13:15'),
(17, 10, 'M', 88, 'aba', 3, '2026-07-16 11:05:34', '22:45'),
(19, 15, 'M', 14, 'a', 3, '2026-08-03 12:23:21', '22:22'),
(20, 15, 'M', 44, 'a', 2, '2026-08-03 15:37:33', '22:22'),
(22, 15, 'M', 43, 'ada', 2, '2026-08-04 15:28:01', '22:22'),
(25, 15, 'M', 13, 'nsei', NULL, '2026-08-05 10:27:20', '23:24'),
(27, 15, 'M', 13, 'a', 2, '2026-08-05 11:31:59', '23:24'),
(29, 15, 'M', 2, 'a', 2, '2026-08-05 11:33:09', '22:22'),
(31, 15, 'M', 13, 'a', 2, '2026-08-05 11:47:54', '22:22'),
(32, 15, 'M', 14, 'ad', 2, '2026-08-05 11:49:22', '14:22'),
(36, 15, 'M', 14, 'a', NULL, '2026-08-06 12:09:20', '23:11'),
(38, 15, 'F', 15, 'as', 3, '2026-08-27 10:28:10', '15:15'),
(39, 15, 'M', 22, 'a', 2, '2026-08-27 15:47:51', '15:00'),
(40, 11, 'M', 14, 'aqa', 3, '2026-08-28 10:08:37', '15:30'),
(41, 15, 'M', 15, '15', NULL, '2026-08-31 09:48:49', '15:15'),
(42, 10, 'M', 15, 'a', 3, '2026-08-31 15:56:01', '15:15'),
(43, 15, 'M', 15, 'B', 3, '2026-09-01 10:29:46', '15:44'),
(44, 15, 'F', 14, 'qa', 3, '2026-09-15 11:48:38', '14:14'),
(45, 8, 'F', 14, 'w', 3, '2026-09-16 11:02:52', '14:14'),
(46, 15, 'F', 12, 'a', 2, '2026-10-02 15:28:38', '15:13'),
(47, 13, 'M', 15, 'a', 2, '2026-10-02 15:29:26', '13:31'),
(48, 10, 'M', 15, 'morreur', 3, '2026-07-07 14:23:31', '13:33'),
(49, 10, 'M', 26, 'xanina', 4, '2026-07-07 16:03:08', '15:15'),
(50, 10, 'M', 22, 'Caiu de um calhau', 3, '2026-07-08 14:00:46', '23:33'),
(51, 11, 'F', 14, 'morreu', 2, '2026-11-05 11:10:40', '15:32'),
(52, 8, 'M', 16, 'jabardou', 3, '2026-07-08 14:52:30', ''),
(53, 11, 'F', 14, 'vaca', 3, '2026-11-12 12:18:49', '11:11'),
(56, 11, 'F', 14, 'asd', 650, '2026-11-26 16:42:31', '22:22'),
(57, 11, 'M', 15, 'adasdad', 327, '2026-11-26 17:21:22', '14:15'),
(59, 22, 'M', 2, 'p', NULL, '2026-11-27 16:47:38', '22:22');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_imagem`
--

CREATE TABLE `tb_imagem` (
  `id_imagem` int(11) NOT NULL,
  `UtilizadorID` int(11) NOT NULL,
  `caminho` varchar(255) NOT NULL DEFAULT 'default_avatar.png',
  `DataUpload` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_imagem`
--

INSERT INTO `tb_imagem` (`id_imagem`, `UtilizadorID`, `caminho`, `DataUpload`) VALUES
(1, 1, 'default_avatar.png', '2026-07-09 09:39:38'),
(2, 2, 'default_avatar.png', '2026-07-09 09:39:38'),
(3, 3, 'default_avatar.png', '2026-07-09 09:39:38'),
(4, 4, 'default_avatar.png', '2026-07-09 09:39:38');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_infantarios`
--

CREATE TABLE `tb_infantarios` (
  `InfatarioID` int(11) NOT NULL,
  `PraiaID` int(11) NOT NULL,
  `Nome` varchar(255) NOT NULL,
  `Numero_kids` int(11) NOT NULL,
  `Numero_educadores` varchar(20) DEFAULT NULL,
  `Frequência` varchar(255) NOT NULL,
  `Periodo` varchar(20) NOT NULL,
  `UtilizadorID` int(10) UNSIGNED DEFAULT NULL,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_infantarios`
--

INSERT INTO `tb_infantarios` (`InfatarioID`, `PraiaID`, `Nome`, `Numero_kids`, `Numero_educadores`, `Frequência`, `Periodo`, `UtilizadorID`, `DataCriacao`) VALUES
(1, 11, 'Carvalhos', 70, '23', 'semanal', 'Manhã', 3, '2026-07-07 14:23:43'),
(7, 8, 'gaia', 200, '1', 'A cada 3 dias', 'Tarde', 4, '2026-07-09 11:26:58'),
(8, 8, 'Carvalhos', 20, '3', 'A cada 3 dias', 'Final da tarde', 4, '2026-07-09 15:58:41'),
(9, 13, 'abc', 230, '1', 'Diariamente', 'Final da tarde', 4, '2026-07-10 15:44:28'),
(10, 13, 'esqueci', 0, '250', 'Mensalmente', 'Manhã', 4, '2026-07-10 15:44:53'),
(11, 8, 'alguemn', 24, '24', 'A cada 5 dias', 'Dia todo', 4, '2026-07-10 15:45:08'),
(12, 15, 'Barracas', 50, '12', 'A cada 5 dias', 'Tarde', 2, '2026-07-13 16:07:42'),
(13, 15, 'roberto', 2, '20', 'Diariamente', 'Tarde', 2, '2026-08-03 15:46:56'),
(14, 15, 'Quim', 2, '22', 'Diariamente', 'Final da tarde', 3, '2026-08-03 15:55:32'),
(16, 15, 'Carvalhos', 23, '30', 'Diariamente', 'Manhã', 2, '2026-08-05 11:23:00'),
(17, 15, 'Gaia aprende+', 25, '4', 'A cada 3 dias', 'Tarde', 2, '2026-08-05 11:42:57'),
(18, 15, 'Alguma coisa', 13, '4', 'Mensalmente', 'Final da tarde', 2, '2026-08-05 11:43:14'),
(19, 15, 'ajas', 42, '5', 'A cada 5 dias', 'Manhã', 2, '2026-08-05 11:44:56'),
(20, 15, 'kad', 22, '12', 'A cada 3 dias', 'Final da tarde', 2, '2026-08-05 11:49:07'),
(21, 15, 'a', 3, '3', 'A cada 3 dias', 'Manhã', 2, '2026-08-07 14:38:16'),
(22, 15, 'Carvalhos', 15, '3', 'semanal', 'Tarde', NULL, '2026-08-26 12:01:34'),
(23, 15, 'Gaia', 15, '12', 'Diariamente', 'Tarde', 2, '2026-08-27 10:28:35'),
(24, 15, 'Jarbas', 20, '5', 'A cada 2 dias', 'Dia todo', 2, '2026-08-27 17:29:39'),
(25, 10, 'Carvalhos', 20, '5', 'A cada 5 dias', 'Manhã', 3, '2026-08-28 10:10:41'),
(26, 15, 'fa', 154, '14', 'A cada 2 dias', 'Dia todo', 2, '2026-09-02 11:23:49'),
(27, 15, 'a', 1, '1', 'A cada 3 dias', 'Manhã', 3, '2026-09-15 11:49:30'),
(29, 9, 'Gaia', 20, '20', 'A cada 5 dias', 'Tarde', 3, '2026-07-08 14:57:12'),
(31, 13, 'TCP GAYA', 25, '14', 'A cada 3 dias', 'Tarde', 650, '2026-11-26 16:45:56');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_material`
--

CREATE TABLE `tb_material` (
  `MaterialID` int(11) NOT NULL,
  `Quantidade` int(11) NOT NULL,
  `UtilizadorID` int(11) DEFAULT NULL,
  `tb_curativosID` int(11) NOT NULL,
  `material` varchar(225) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_material`
--

INSERT INTO `tb_material` (`MaterialID`, `Quantidade`, `UtilizadorID`, `tb_curativosID`, `material`) VALUES
(17, 4, 3, 19, 'Boia de salvamento'),
(18, 3, 3, 19, 'Apito'),
(19, 1, 2, 20, 'Apito'),
(20, 3, 2, 20, 'Kit de primeiros socorros'),
(24, 4, 0, 13, 'Apito'),
(31, 4, 2, 22, 'Apito'),
(32, 3, NULL, 25, 'Bandagem'),
(36, 34, 2, 29, 'Outra Coisa'),
(38, 3, 2, 31, 'Bandagem'),
(39, 4, 2, 32, 'Gelo'),
(42, 3, NULL, 27, 'Gelo'),
(43, 4, NULL, 27, 'Bandagem'),
(47, 3, NULL, 36, 'Bandagem'),
(51, 5, 3, 38, 'Outra Coisa'),
(53, 2, 2, 39, 'Binóculos'),
(55, 2, 3, 40, 'Bandagem'),
(56, 1, NULL, 41, 'Bandagem'),
(57, 2, NULL, 41, 'Gelo'),
(81, 2, 3, 43, 'Pensos'),
(82, 1, 2, 42, 'Outra Coisa'),
(83, 2, 2, 42, 'Pensos'),
(84, 1, 2, 42, 'Spray'),
(103, 10, 2, 7, 'Outra Coisa'),
(110, 3, 2, 45, 'Bandagem'),
(111, 1, 2, 45, 'Gelo'),
(112, 1, 2, 45, 'Pensos'),
(113, 1, 2, 44, 'Gelo'),
(114, 4, 2, 44, 'Outra Coisa'),
(118, 1, 2, 46, 'Outra Coisa'),
(119, 2, 2, 47, 'Pensos'),
(130, 1, 2, 48, 'Spray'),
(131, 1, NULL, 49, 'Outra Coisa'),
(132, 1, 2, 50, 'Spray'),
(133, 3, 2, 51, 'Gelo'),
(136, 1, 3, 53, 'Pensos'),
(137, 1, 3, 53, 'Spray'),
(138, 1, 650, 56, 'Gelo'),
(139, 1, 650, 56, 'Pensos'),
(140, 1, 327, 57, 'Bandagem');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_registos_eliminados`
--

CREATE TABLE `tb_registos_eliminados` (
  `RegistoEliminadoID` bigint(20) UNSIGNED NOT NULL,
  `Tipo` varchar(20) NOT NULL,
  `UtilizadorID` int(11) DEFAULT NULL,
  `DadosJSON` longtext NOT NULL,
  `EliminadoEm` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_registos_eliminados`
--

INSERT INTO `tb_registos_eliminados` (`RegistoEliminadoID`, `Tipo`, `UtilizadorID`, `DadosJSON`, `EliminadoEm`) VALUES
(7, 'salvamento', 650, '{\"registo\":{\"SalvamentoID\":34,\"PraiaID\":11,\"Genero\":\"M\",\"Idade\":1,\"Hora\":\"23:07\",\"Breve_descricao\":\"0\",\"UtilizadorID\":650,\"DataCriacao\":\"2026-11-27 14:33:20\"},\"materiais\":[],\"testemunhas\":[{\"Nome\":\"ricardo\",\"Contacto\":\"000000001\"}]}', '2026-11-27 14:34:20'),
(8, 'infantario', 650, '{\"registo\":{\"InfatarioID\":32,\"PraiaID\":15,\"Nome\":\"0\",\"Numero_kids\":1,\"Numero_educadores\":\"1\",\"Frequência\":\"A cada 5 dias\",\"Periodo\":\"Manhã\",\"UtilizadorID\":650,\"DataCriacao\":\"2026-11-27 14:32:17\"},\"materiais\":[],\"testemunhas\":[]}', '2026-11-27 14:34:23'),
(9, 'curativo', 650, '{\"registo\":{\"tb_curativosID\":58,\"PraiaID\":11,\"Genero\":\"M\",\"Idade\":2,\"Resumo_incidente\":\".\",\"UtilizadorID\":650,\"DataCriacao\":\"2026-11-27 14:31:46\",\"Hora\":\"23:07\"},\"materiais\":[{\"material\":\"Outro item\",\"Quantidade\":1,\"UtilizadorID\":650},{\"material\":\"Pensos\",\"Quantidade\":2,\"UtilizadorID\":650}],\"testemunhas\":[]}', '2026-11-27 14:34:25'),
(10, 'salvamento', 0, '{\"registo\":{\"SalvamentoID\":35,\"PraiaID\":15,\"Genero\":\"M\",\"Idade\":22,\"Hora\":\"22:22\",\"Breve_descricao\":\"0\",\"UtilizadorID\":0,\"DataCriacao\":\"2026-11-27 14:49:57\"},\"materiais\":[],\"testemunhas\":[]}', '2026-11-27 14:51:20'),
(11, 'salvamento', NULL, '{\"registo\":{\"SalvamentoID\":36,\"PraiaID\":11,\"Genero\":\"M\",\"Idade\":0,\"Hora\":\"22:22\",\"Breve_descricao\":\".\",\"UtilizadorID\":null,\"DataCriacao\":\"2026-11-27 16:43:47\"},\"materiais\":[],\"testemunhas\":[]}', '2026-11-27 16:44:30');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_salvamentos`
--

CREATE TABLE `tb_salvamentos` (
  `SalvamentoID` int(11) NOT NULL,
  `PraiaID` int(11) NOT NULL,
  `Genero` enum('M','F','O') NOT NULL,
  `Idade` int(11) NOT NULL,
  `Hora` varchar(6) NOT NULL,
  `Breve_descricao` varchar(225) NOT NULL,
  `UtilizadorID` int(10) UNSIGNED DEFAULT NULL,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_salvamentos`
--

INSERT INTO `tb_salvamentos` (`SalvamentoID`, `PraiaID`, `Genero`, `Idade`, `Hora`, `Breve_descricao`, `UtilizadorID`, `DataCriacao`) VALUES
(1, 10, 'M', 15, '02:00', 'babe', 3, '2026-07-07 14:23:53'),
(2, 15, 'M', 14, '15:03', 'Joao', 3, '2026-07-07 14:23:53'),
(4, 8, 'M', 2, '20:20', 'Afogamento', 3, '2026-07-08 14:52:41'),
(5, 9, 'M', 20, '22:22', 'desidratacao', 3, '2026-07-08 15:27:04'),
(6, 11, 'M', 56, '22:56', 'afogou-se', 4, '2026-07-09 11:08:08'),
(7, 13, 'F', 100, '03:33', 'jesus', 4, '2026-07-09 11:08:26'),
(9, 10, 'F', 26, '16:45', 'esqueci-me', 4, '2026-07-10 15:43:20'),
(10, 11, 'F', 26, '16:45', 'lembrei-me', 4, '2026-07-10 15:43:33'),
(11, 15, 'M', 14, '23:00', 'asas', 2, '2026-07-13 14:25:09'),
(12, 15, 'M', 16, '22:22', 'tatata', 2, '2026-07-13 14:29:13'),
(13, 15, 'M', 16, '22:22', 'tatata', 2, '2026-07-13 14:29:37'),
(14, 10, 'F', 43, '21:22', 'aa', 2, '2026-08-04 15:40:13'),
(15, 15, 'M', 13, '14:54', 'nsei', 2, '2026-08-05 11:35:28'),
(16, 15, 'M', 15, '22:02', 'abas', 2, '2026-08-05 11:43:47'),
(17, 15, 'M', 53, '22:22', 'aa', 2, '2026-08-05 11:43:59'),
(18, 15, 'M', 32, '15:42', 'vai', 2, '2026-08-05 11:49:35'),
(19, 15, 'M', 18, '22:22', 'aa', 2, '2026-08-06 12:10:17'),
(20, 10, 'F', 14, '14:15', 'sim', NULL, '2026-08-06 12:11:28'),
(21, 13, 'F', 12, '03:00', 'abas', 3, '2026-08-06 14:49:45'),
(22, 15, 'M', 14, '22:22', 'aba', 3, '2026-08-06 17:00:42'),
(23, 9, 'F', 16, '14:15', 'as', NULL, '2026-08-27 10:28:59'),
(24, 15, 'F', 25, '09:30', 't', 2, '2026-08-27 17:29:11'),
(25, 9, 'F', 15, '15:30', 'aaa', 3, '2026-08-28 10:11:36'),
(26, 15, 'M', 26, '03:33', 'sd', NULL, '2026-10-09 11:52:11'),
(28, 15, 'M', 15, '22:42', 'AS', NULL, '2026-10-09 11:55:58'),
(29, 15, 'M', 12, '12:12', '12', NULL, '2026-10-09 12:00:20'),
(30, 15, 'M', 15, '13:25', 'aaa', 2, '2026-10-09 12:02:36'),
(31, 15, 'M', 16, '15:15', 'fd', NULL, '2026-10-15 16:25:27'),
(32, 9, 'M', 17, '22:45', '13', NULL, '2026-10-16 17:46:22'),
(33, 10, 'M', 25, '14:15', 'ades', 650, '2026-11-26 16:44:05');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tb_salvamento_testemunhas`
--

CREATE TABLE `tb_salvamento_testemunhas` (
  `TestemunhaID` int(11) NOT NULL,
  `SalvamentoID` int(11) NOT NULL,
  `Nome` varchar(255) NOT NULL,
  `Indicativo` varchar(5) NOT NULL DEFAULT '+351',
  `Contacto` varchar(14) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `tb_salvamento_testemunhas`
--

INSERT INTO `tb_salvamento_testemunhas` (`TestemunhaID`, `SalvamentoID`, `Nome`, `Indicativo`, `Contacto`) VALUES
(1, 28, 'Ricardo', '+351', '963229969'),
(2, 29, 'Abas', '+351', '999999999'),
(3, 30, 'Jorge', '+351', '999000000'),
(4, 30, 'aad', '+351', '222222222'),
(5, 31, 'Joao', '+351', '911152490'),
(8, 32, 'Ricardo', '+351', '922222222'),
(10, 1, 'Ricardo', '+351', '333333333');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `materiais`
--
ALTER TABLE `materiais`
  ADD PRIMARY KEY (`MateriaisID`),
  ADD UNIQUE KEY `Nome` (`Nome`);

--
-- Índices de tabela `praias`
--
ALTER TABLE `praias`
  ADD PRIMARY KEY (`PraiaID`),
  ADD UNIQUE KEY `Nome` (`Nome`);

--
-- Índices de tabela `tb_curativos`
--
ALTER TABLE `tb_curativos`
  ADD PRIMARY KEY (`tb_curativosID`),
  ADD KEY `fk_curativo` (`UtilizadorID`),
  ADD KEY `fk_curativo_praia` (`PraiaID`);

--
-- Índices de tabela `tb_imagem`
--
ALTER TABLE `tb_imagem`
  ADD PRIMARY KEY (`id_imagem`),
  ADD UNIQUE KEY `UtilizadorID` (`UtilizadorID`);

--
-- Índices de tabela `tb_infantarios`
--
ALTER TABLE `tb_infantarios`
  ADD PRIMARY KEY (`InfatarioID`),
  ADD KEY `fk_infantario` (`UtilizadorID`),
  ADD KEY `fk_infantario_praia` (`PraiaID`);

--
-- Índices de tabela `tb_material`
--
ALTER TABLE `tb_material`
  ADD PRIMARY KEY (`MaterialID`),
  ADD KEY `tb_curativosID` (`tb_curativosID`);

--
-- Índices de tabela `tb_registos_eliminados`
--
ALTER TABLE `tb_registos_eliminados`
  ADD PRIMARY KEY (`RegistoEliminadoID`),
  ADD KEY `idx_registos_eliminados_expiracao` (`EliminadoEm`),
  ADD KEY `idx_registos_eliminados_utilizador` (`UtilizadorID`,`EliminadoEm`);

--
-- Índices de tabela `tb_salvamentos`
--
ALTER TABLE `tb_salvamentos`
  ADD PRIMARY KEY (`SalvamentoID`),
  ADD KEY `fk_salvamentos` (`UtilizadorID`),
  ADD KEY `fk_salvamento_praia` (`PraiaID`);

--
-- Índices de tabela `tb_salvamento_testemunhas`
--
ALTER TABLE `tb_salvamento_testemunhas`
  ADD PRIMARY KEY (`TestemunhaID`),
  ADD KEY `fk_testemunha_salvamento` (`SalvamentoID`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `materiais`
--
ALTER TABLE `materiais`
  MODIFY `MateriaisID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de tabela `praias`
--
ALTER TABLE `praias`
  MODIFY `PraiaID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de tabela `tb_curativos`
--
ALTER TABLE `tb_curativos`
  MODIFY `tb_curativosID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `tb_imagem`
--
ALTER TABLE `tb_imagem`
  MODIFY `id_imagem` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `tb_infantarios`
--
ALTER TABLE `tb_infantarios`
  MODIFY `InfatarioID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT de tabela `tb_material`
--
ALTER TABLE `tb_material`
  MODIFY `MaterialID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=144;

--
-- AUTO_INCREMENT de tabela `tb_registos_eliminados`
--
ALTER TABLE `tb_registos_eliminados`
  MODIFY `RegistoEliminadoID` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de tabela `tb_salvamentos`
--
ALTER TABLE `tb_salvamentos`
  MODIFY `SalvamentoID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT de tabela `tb_salvamento_testemunhas`
--
ALTER TABLE `tb_salvamento_testemunhas`
  MODIFY `TestemunhaID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `tb_curativos`
--
ALTER TABLE `tb_curativos`
  ADD CONSTRAINT `fk_curativo_praia` FOREIGN KEY (`PraiaID`) REFERENCES `praias` (`PraiaID`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `tb_infantarios`
--
ALTER TABLE `tb_infantarios`
  ADD CONSTRAINT `fk_infantario_praia` FOREIGN KEY (`PraiaID`) REFERENCES `praias` (`PraiaID`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `tb_material`
--
ALTER TABLE `tb_material`
  ADD CONSTRAINT `tb_material_ibfk_1` FOREIGN KEY (`tb_curativosID`) REFERENCES `tb_curativos` (`tb_curativosID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Restrições para tabelas `tb_salvamentos`
--
ALTER TABLE `tb_salvamentos`
  ADD CONSTRAINT `fk_salvamento_praia` FOREIGN KEY (`PraiaID`) REFERENCES `praias` (`PraiaID`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `tb_salvamento_testemunhas`
--
ALTER TABLE `tb_salvamento_testemunhas`
  ADD CONSTRAINT `fk_testemunha_salvamento` FOREIGN KEY (`SalvamentoID`) REFERENCES `tb_salvamentos` (`SalvamentoID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
