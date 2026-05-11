// ** Type import
import { HorizontalNavItemsType } from 'src/@core/layouts/types'

const navigation = (): HorizontalNavItemsType => [
  {
    title: 'Início',
    path: '/home',
    icon: 'bx:home-circle'
  },
  {
    title: 'Cadastros',
    icon: 'bx:spreadsheet',
    children: [
      {
        title: 'Categorias',
        path: '/categories',
        icon: 'bx:category'
      },
      {
        title: 'Produtos',
        path: '/products',
        icon: 'bx:package'
      }
    ]
  },
  {
    path: '/acl',
    action: 'read',
    subject: 'acl-page',
    title: 'Access Control',
    icon: 'bx:shield'
  }
]

export default navigation
